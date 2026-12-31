<?php

/*
 * JournalDiff.php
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

/**
 * Turns two snapshots of a journal into audit log actions.
 */
final class JournalDiff
{
    /**
     * @return array<int, array{string, mixed, mixed}> action, before, after
     */
    public static function between(array $old, ?array $new): array
    {
        if (null === $new || $new['deleted']) {
            return $old['deleted'] ? [] : [['delete_journal', $old['description'], null]];
        }
        if ($old['deleted']) {
            return [['restore_journal', null, $new['description']]];
        }
        $changes = [];
        if ($old['type'] !== $new['type']) {
            $changes[] = ['update_transaction_type', $old['type'], $new['type']];
        }
        if ($old['description'] !== $new['description']) {
            $changes[] = ['update_description', $old['description'], $new['description']];
        }
        if ($old['date'] !== $new['date'] || $old['date_tz'] !== $new['date_tz']) {
            $changes[] = ['update_date', trim($old['date'].' '.$old['date_tz']), trim($new['date'].' '.$new['date_tz'])];
        }
        foreach (['source' => 'set_source', 'destination' => 'set_destination'] as $side => $action) {
            if (null !== $old[$side] && null !== $new[$side] && array_keys($old[$side]) !== array_keys($new[$side])) {
                $changes[] = [$action, current($old[$side]), current($new[$side])];
            }
        }
        foreach (['amount' => 'update_amount', 'foreign' => 'update_foreign_amount'] as $key => $action) {
            $from = $old[$key] ?? null;
            $to   = $new[$key] ?? null;
            // a journal halfway through being built has no amount yet.
            if ($from !== $to && ('foreign' === $key || (null !== $from && null !== $to))) {
                $changes[] = [$action, $from, $to];
            }
        }
        if ($old['reconciled'] !== $new['reconciled']) {
            $changes[] = ['update_reconciled', $old['reconciled'] ? 'yes' : 'no', $new['reconciled'] ? 'yes' : 'no'];
        }
        foreach (['categories' => ['set_category', 'clear_category'], 'budgets' => ['set_budget', 'clear_budget'], 'bill' => ['set_bill', 'clear_bill']] as $key => [$set, $clear]) {
            if (self::ids($old[$key]) !== self::ids($new[$key])) {
                $from      = implode(', ', $old[$key]);
                $to        = implode(', ', $new[$key]);
                $changes[] = [] === $new[$key] ? [$clear, $from, null] : [$set, $from, $to];
            }
        }
        foreach (['tags' => ['add_tag', 'clear_tag'], 'attachments' => ['add_attachment', 'remove_attachment'], 'links' => ['add_link', 'remove_link']] as $key => [$add, $remove]) {
            foreach (array_diff_key($old[$key], $new[$key]) as $value) {
                $changes[] = [$remove, $value['label'] ?? $value, null];
            }
            foreach (array_diff_key($new[$key], $old[$key]) as $value) {
                $changes[] = [$add, null, $value['label'] ?? $value];
            }
        }
        foreach (array_intersect_key($new['attachments'], $old['attachments']) as $id => $name) {
            if ($name !== $old['attachments'][$id]) {
                $changes[] = ['update_attachment', $old['attachments'][$id], $name];
            }
        }
        foreach (array_intersect_key($new['links'], $old['links']) as $id => $link) {
            if ($link['key'] !== $old['links'][$id]['key']) {
                $changes[] = ['update_link', $old['links'][$id]['label'], $link['label']];
            }
        }
        if ($old['notes'] !== $new['notes']) {
            $changes[] = '' === $new['notes'] ? ['clear_notes', $old['notes'], null] : ['update_notes', $old['notes'], $new['notes']];
        }
        foreach (array_keys($old['meta'] + $new['meta']) as $name) {
            $from = $old['meta'][$name] ?? '';
            $to   = $new['meta'][$name] ?? '';
            if ($from !== $to) {
                $changes[] = ['update_meta', ['name' => $name, 'value' => $from], ['name' => $name, 'value' => $to]];
            }
        }
        foreach (array_keys($old['piggies'] + $new['piggies']) as $id) {
            $piggy      = $new['piggies'][$id] ?? $old['piggies'][$id];
            $difference = bcsub((string) ($new['piggies'][$id]['amount'] ?? '0'), (string) ($old['piggies'][$id]['amount'] ?? '0'), 12);
            $sign       = bccomp($difference, '0', 12);
            if (0 !== $sign) {
                $piggy['amount'] = ltrim($difference, '-');
                $changes[]       = [1 === $sign ? 'add_to_piggy' : 'remove_from_piggy', null, $piggy];
            }
        }
        if ($old['location'] !== $new['location']) {
            $changes[] = ['update_location', $old['location'], $new['location']];
        }

        return $changes;
    }

    private static function ids(array $set): array
    {
        $ids = array_keys($set);
        sort($ids);

        return $ids;
    }
}
