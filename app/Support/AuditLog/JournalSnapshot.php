<?php

/*
 * JournalSnapshot.php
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

use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use Illuminate\Support\Facades\DB;

/**
 * How transaction journals look right now, with the names of the things they point to.
 */
final class JournalSnapshot
{
    // set by Firefly III for itself, not something anybody edits.
    private const array IGNORED_META = ['import_hash', 'import_hash_v2', '_internal_previous_date'];

    /**
     * @param array<int, int> $journalIds
     *
     * @return array<int, array<string, mixed>>
     */
    public function take(array $journalIds): array
    {
        $result = [];
        foreach (array_chunk(array_values($journalIds), 400) as $ids) {
            $result += $this->chunk($ids);
        }

        return $result;
    }

    private function chunk(array $ids): array
    {
        $result = [];
        $rows   = DB::table('transaction_journals as j')
            ->leftJoin('transaction_types as t', 't.id', '=', 'j.transaction_type_id')
            ->leftJoin('transaction_groups as g', 'g.id', '=', 'j.transaction_group_id')
            ->leftJoin('bills as b', 'b.id', '=', 'j.bill_id')
            ->whereIn('j.id', $ids)
            ->get(['j.id', 'j.transaction_group_id', 'j.description', 'j.date', 'j.date_tz', 'j.deleted_at', 't.type', 'j.bill_id', 'b.name as bill', 'g.title as group_title'])
        ;
        foreach ($rows as $row) {
            $result[(int) $row->id] = [
                'group_id'    => (int) $row->transaction_group_id,
                'group_title' => (string) $row->group_title,
                'deleted'     => null !== $row->deleted_at,
                'description' => (string) $row->description,
                'date'        => substr((string) $row->date, 0, 19),
                'date_tz'     => (string) $row->date_tz,
                'type'        => (string) $row->type,
                'bill'        => null === $row->bill_id ? [] : [(int) $row->bill_id => (string) $row->bill],
                'source'      => null,
                'destination' => null,
                'reconciled'  => false,
                'categories'  => [],
                'budgets'     => [],
                'tags'        => [],
                'notes'       => '',
                'meta'        => [],
                'links'       => [],
                'attachments' => [],
                'piggies'     => [],
                'location'    => '',
            ];
        }
        $this->addTransactions($result, $ids);
        $this->addNamed($result, $ids, 'categories', 'category_transaction_journal', 'categories', 'category_id', 'name');
        $this->addNamed($result, $ids, 'budgets', 'budget_transaction_journal', 'budgets', 'budget_id', 'name');
        $this->addNamed($result, $ids, 'tags', 'tag_transaction_journal', 'tags', 'tag_id', 'tag');
        $this->addOthers($result, $ids);
        $this->addLinks($result, $ids);
        $this->addPiggies($result, $ids);

        // rows can be left behind by a journal that was erased: that is not a journal.
        return array_filter($result, static fn (array $journal): bool => array_key_exists('deleted', $journal));
    }

    private function addLinks(array &$result, array $ids): void
    {
        $links = DB::table('journal_links as l')
            ->join('link_types as t', 't.id', '=', 'l.link_type_id')
            ->join('transaction_journals as s', 's.id', '=', 'l.source_id')
            ->join('transaction_journals as d', 'd.id', '=', 'l.destination_id')
            ->where(static fn ($query) => $query->whereIn('l.source_id', $ids)->orWhereIn('l.destination_id', $ids))
            ->get(['l.id', 'l.link_type_id', 'l.source_id', 'l.destination_id', 'l.comment', 't.inward', 't.outward', 's.description as source', 'd.description as destination'])
        ;
        $notes = DB::table('notes')->where('noteable_type', TransactionJournalLink::class)->whereIn('noteable_id', $links->pluck('id')->all())->whereNull('deleted_at')->pluck('text', 'noteable_id');
        foreach ($links as $link) {
            $note = trim($link->comment.' '.($notes[$link->id] ?? ''));
            $text = '' === $note ? '' : sprintf(' (%s)', $note);
            // the key leaves out the descriptions: renaming the other side does not change the link.
            $key  = implode('|', [$link->link_type_id, $link->source_id, $link->destination_id, $note]);
            foreach ([[(int) $link->source_id, $link->outward, $link->destination], [(int) $link->destination_id, $link->inward, $link->source]] as [$journal, $verb, $other]) {
                if (array_key_exists($journal, $result)) {
                    $result[$journal]['links'][(int) $link->id] = ['key' => $key, 'label' => sprintf('%s "%s"%s', $verb, $other, $text)];
                }
            }
        }
    }

    private function addNamed(array &$result, array $ids, string $key, string $pivot, string $table, string $foreign, string $name): void
    {
        $rows = DB::table($pivot.' as p')->join($table.' as n', 'n.id', '=', 'p.'.$foreign)->whereIn('p.transaction_journal_id', $ids)->get(['p.transaction_journal_id as journal', 'n.id', 'n.'.$name.' as name']);
        foreach ($rows as $row) {
            $result[(int) $row->journal][$key][(int) $row->id] = (string) $row->name;
        }
    }

    private function addOthers(array &$result, array $ids): void
    {
        $class = TransactionJournal::class;
        foreach (DB::table('notes')->where('noteable_type', $class)->whereIn('noteable_id', $ids)->whereNull('deleted_at')->get(['noteable_id', 'text']) as $note) {
            $result[(int) $note->noteable_id]['notes'] = (string) $note->text;
        }
        foreach (DB::table('journal_meta')->whereIn('transaction_journal_id', $ids)->whereNull('deleted_at')->whereNotIn('name', self::IGNORED_META)->get(['transaction_journal_id', 'name', 'data']) as $meta) {
            $value = json_decode((string) $meta->data, true);
            $value = is_scalar($value) || null === $value ? (string) $value : (string) json_encode($value);
            if ('' !== $value && !str_ends_with((string) $meta->name, '_tz')) {
                $result[(int) $meta->transaction_journal_id]['meta'][(string) $meta->name] = $value;
            }
        }
        foreach (DB::table('attachments')->where('attachable_type', $class)->whereIn('attachable_id', $ids)->whereNull('deleted_at')->get(['id', 'attachable_id', 'filename']) as $file) {
            $result[(int) $file->attachable_id]['attachments'][(int) $file->id] = (string) $file->filename;
        }
        foreach (DB::table('locations')->where('locatable_type', $class)->whereIn('locatable_id', $ids)->whereNull('deleted_at')->get(['locatable_id', 'latitude', 'longitude']) as $place) {
            $result[(int) $place->locatable_id]['location'] = sprintf('%s, %s', (float) $place->latitude, (float) $place->longitude);
        }
    }

    private function addPiggies(array &$result, array $ids): void
    {
        $events = DB::table('piggy_bank_events as e')->join('piggy_banks as p', 'p.id', '=', 'e.piggy_bank_id')->whereIn('e.transaction_journal_id', $ids)->get(['e.transaction_journal_id', 'p.id', 'p.name', 'e.amount', 'p.transaction_currency_id']);
        if (0 === $events->count()) {
            return;
        }
        $currencies = DB::table('transaction_currencies')->get(['id', 'symbol', 'decimal_places'])->keyBy('id');
        foreach ($events as $event) {
            $journal  = (int) $event->transaction_journal_id;
            $currency = $currencies->get($event->transaction_currency_id);
            $piggy    = $result[$journal]['piggies'][(int) $event->id] ?? [
                'piggy'           => (string) $event->name,
                'amount'          => '0',
                'currency_symbol' => (string) ($currency->symbol ?? ''),
                'decimal_places'  => (int) ($currency->decimal_places ?? 2),
            ];
            $piggy['amount']                                = bcadd($piggy['amount'], (string) $event->amount, 12);
            $result[$journal]['piggies'][(int) $event->id] = $piggy;
        }
    }

    private function addTransactions(array &$result, array $ids): void
    {
        $rows = DB::table('transactions as t')
            ->leftJoin('accounts as a', 'a.id', '=', 't.account_id')
            ->leftJoin('transaction_currencies as c', 'c.id', '=', 't.transaction_currency_id')
            ->leftJoin('transaction_currencies as f', 'f.id', '=', 't.foreign_currency_id')
            ->whereIn('t.transaction_journal_id', $ids)
            ->whereNull('t.deleted_at')
            ->orderBy('t.id')
            ->get(['t.transaction_journal_id', 't.account_id', 'a.name', 't.amount', 't.foreign_amount', 't.reconciled', 'c.code', 'c.symbol', 'c.decimal_places', 'f.code as foreign_code', 'f.symbol as foreign_symbol', 'f.decimal_places as foreign_places'])
        ;
        foreach ($rows as $row) {
            $journal                          = (int) $row->transaction_journal_id;
            $negative                         = str_starts_with((string) $row->amount, '-');
            $side                             = $negative ? 'source' : 'destination';
            $result[$journal][$side]          = [(int) $row->account_id => (string) $row->name];
            $result[$journal]['reconciled']   = $result[$journal]['reconciled'] || (bool) $row->reconciled;
            if (!$negative) {
                $result[$journal]['amount']  = $this->money($row->amount, $row->code, $row->symbol, $row->decimal_places);
                $result[$journal]['foreign'] = null === $row->foreign_amount ? null : $this->money($row->foreign_amount, $row->foreign_code, $row->foreign_symbol, $row->foreign_places);
            }
        }
    }

    private function money(mixed $amount, mixed $code, mixed $symbol, mixed $places): array
    {
        $amount = ltrim((string) $amount, '-');
        // the same number can come back written in more than one way.
        if (str_contains($amount, '.')) {
            $amount = rtrim(rtrim($amount, '0'), '.');
        }

        return ['amount' => $amount, 'currency_code' => (string) $code, 'currency_symbol' => (string) $symbol, 'decimal_places' => (int) $places];
    }
}
