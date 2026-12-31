<?php

/*
 * TransactionHistory.php
 * Copyright (c) 2026 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace FireflyIII\Support\AuditLog;

use FireflyIII\Models\AuditLogEntry;
use FireflyIII\Models\Rule;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\User;

/**
 * The audit log of one transaction group, ready to show.
 */
final class TransactionHistory
{
    private const array DATES          = ['update_date', 'set_transaction_date'];
    private const array NAMED_BY_SPLIT = ['create', 'delete_journal', 'restore_journal'];

    /**
     * @return array<int, array<string, mixed>> newest first
     */
    public function forGroup(TransactionGroup $group): array
    {
        // removed splits are part of the history too.
        $journals = TransactionJournal::withTrashed()->where('transaction_group_id', $group->id)->orderBy('order')->orderByDesc('id')->get();
        $splits   = [];
        if ($journals->count() > 1) {
            $live   = $journals->whereNull('deleted_at')->values();
            $number = 0;
            foreach ($journals as $journal) {
                $label = $journal->description;
                if (null !== $journal->deleted_at) {
                    $label = (string) trans('firefly.history_removed_split', ['description' => $label]);
                }
                if (null === $journal->deleted_at && $live->count() > 1) {
                    $label = sprintf('%d: %s', ++$number, $label);
                }
                $splits[$journal->id] = ['id' => $journal->id, 'label' => $label];
            }
        }
        $entries  = AuditLogEntry::query()
            ->where(static fn ($query) => $query->where('auditable_type', TransactionJournal::class)->whereIn('auditable_id', $journals->pluck('id')))
            ->orWhere(static fn ($query) => $query->where('auditable_type', TransactionGroup::class)->where('auditable_id', $group->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
        ;
        $rules    = Rule::withTrashed()->whereIn('id', $entries->where('changer_type', Rule::class)->pluck('changer_id'))->get()->keyBy('id');
        $users    = User::query()->whereIn('id', $entries->where('changer_type', User::class)->pluck('changer_id'))->pluck('email', 'id');
        $result   = [];
        foreach ($entries as $entry) {
            $who  = ['kind' => 'system', 'name' => (string) trans('firefly.history_system'), 'link' => null];
            if (Rule::class === $entry->changer_type) {
                $rule = $rules->get($entry->changer_id);
                $who  = [
                    'kind' => 'rule',
                    'name' => (string) trans('firefly.history_rule', ['title' => $rule->title ?? sprintf('#%d', $entry->changer_id)]),
                    'link' => null === $rule || null !== $rule->deleted_at ? null : route('rules.edit', [$rule->id]),
                ];
            }
            if (User::class === $entry->changer_type) {
                $you = auth()->id() === $entry->changer_id;
                $who = ['kind' => $you ? 'you' : 'other', 'name' => $you ? (string) trans('firefly.history_you') : (string) ($users[$entry->changer_id] ?? '#'.$entry->changer_id), 'link' => null];
            }
            $result[] = [
                'who'    => $who,
                'action' => $this->label($entry),
                'split'  => TransactionJournal::class === $entry->auditable_type ? $splits[$entry->auditable_id] ?? null : null,
                // the split's label already names it.
                'before' => [] !== $splits && in_array($entry->action, self::NAMED_BY_SPLIT, true) ? null : $this->value($entry->action, $entry->before),
                'after'  => [] !== $splits && in_array($entry->action, self::NAMED_BY_SPLIT, true) ? null : $this->value($entry->action, $entry->after),
                'time'   => $entry->created_at,
                'via'    => null === $entry->via ? '' : (string) trans('firefly.history_via_'.$entry->via),
            ];
        }

        return ['entries' => $result, 'splits' => array_values($splits)];
    }

    private function label(AuditLogEntry $entry): string
    {
        if ('update_meta' === $entry->action) {
            $name  = (string) ($entry->after['name'] ?? '');
            $key   = 'list.'.$name;
            $label = (string) trans($key);

            return (string) trans('firefly.ale_action_update_meta', ['field' => $label === $key ? str_replace('_', ' ', $name) : $label]);
        }

        return (string) trans('firefly.ale_action_'.$entry->action);
    }

    /**
     * @return null|array{type: string, value: mixed}
     */
    private function value(string $action, mixed $value): ?array
    {
        if (is_array($value) && array_key_exists('currency_symbol', $value)) {
            if (null === ($value['amount'] ?? null)) {
                return null;
            }

            return ['type' => 'money', 'value' => $value + ['piggy' => null]];
        }
        if (is_array($value) && array_key_exists('name', $value)) {
            $name  = (string) $value['name'];
            $value = $value['value'] ?? '';
            if (str_ends_with($name, '_date') && '' !== $value) {
                return ['type' => 'day', 'value' => carbonize((string) $value)];
            }
        }
        if (is_array($value)) {
            $value = implode(', ', array_filter($value, is_scalar(...)));
        }
        if (null === $value || '' === (string) $value) {
            return null;
        }
        if (in_array($action, self::DATES, true)) {
            return ['type' => 'date', 'value' => carbonize((string) $value)];
        }
        if ('update_transaction_type' === $action) {
            return ['type' => 'text', 'value' => (string) trans('firefly.'.$value)];
        }
        if ('update_reconciled' === $action) {
            return ['type' => 'text', 'value' => (string) trans('firefly.'.$value)];
        }

        return ['type' => 'text', 'value' => (string) $value];
    }
}
