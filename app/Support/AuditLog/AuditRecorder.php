<?php

/*
 * AuditRecorder.php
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

use Closure;
use FireflyIII\Models\AuditLogEntry;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionJournalLink;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Logs every change to a transaction, whoever makes it.
 *
 * Transactions are written by services, rules (often with the query builder), observers and console commands,
 * so this does not rely on any of them: it looks at every write before it runs, remembers how the affected
 * transactions looked, and compares that with how they look when the work is done.
 */
final class AuditRecorder
{
    public const string SYSTEM = 'System';

    private const int CHUNK = 400;

    // columns that are bookkeeping or derived from other values: changing only these is not a change.
    private const array IGNORED_COLUMNS = [
        'updated_at',
        'created_at',
        'balance_dirty',
        'balance_before',
        'balance_after',
        'native_amount',
        'native_foreign_amount',
        'order',
        'completed',
        'encrypted',
        'tag_count',
    ];

    // table => columns that say which record a row belongs to.
    private const array TABLES = [
        'transaction_journals'         => ['id'],
        'transaction_groups'           => ['id'],
        'transactions'                 => ['transaction_journal_id'],
        'category_transaction_journal' => ['transaction_journal_id'],
        'budget_transaction_journal'   => ['transaction_journal_id'],
        'tag_transaction_journal'      => ['transaction_journal_id'],
        'journal_meta'                 => ['transaction_journal_id'],
        'piggy_bank_events'            => ['transaction_journal_id'],
        'journal_links'                => ['source_id', 'destination_id'],
        'notes'                        => ['noteable_id', 'noteable_type'],
        'attachments'                  => ['attachable_id', 'attachable_type'],
        'locations'                    => ['locatable_id', 'locatable_type'],
    ];

    /** @var array<int, string> how each touched journal looked before, serialized to stay small */
    private array $before    = [];
    private ?Model $changer  = null;

    /** @var array<int, true> journals made since the last flush */
    private array $created   = [];
    private bool $flushing   = false;

    public function __construct(private readonly JournalSnapshot $snapshot) {}

    /**
     * Everything the callback changes is logged under the given changer (a rule), not under the user.
     */
    public function actingAs(Model $changer, Closure $callback): mixed
    {
        $this->flush();
        $previous      = $this->changer;
        $this->changer = $changer;

        try {
            return $callback();
        } finally {
            $this->flush();
            $this->changer = $previous;
        }
    }

    public function beforeQuery(string $sql, array $bindings, Connection $connection): void
    {
        if ($this->flushing || 1 !== preg_match('/^\s*(insert(?:\s+or)?(?:\s+ignore)?\s+into|update|delete\s+from)\s+[`"\[]?(\w+)/i', $sql, $match)) {
            return;
        }
        $table = strtolower($match[2]);
        if (!array_key_exists($table, self::TABLES)) {
            return;
        }

        try {
            $verb = strtolower(substr($match[1], 0, 6));
            if ('insert' === $verb) {
                $this->watch($this->journalsOfInsert($table, $sql, $bindings));

                return;
            }
            $this->watch($this->journalsOfWhere($table, $verb, $sql, $bindings, $connection));
        } catch (Throwable $e) {
            // never let the audit log stop the change itself.
            Log::error(sprintf('Audit log could not look at a write to "%s": %s', $table, $e->getMessage()));
        }
    }

    public function created(int $journalId): void
    {
        $this->created[$journalId] = true;
    }

    /**
     * Writes an entry for everything that changed since the journals were first touched.
     */
    public function flush(): void
    {
        if ($this->flushing || ([] === $this->before && [] === $this->created)) {
            return;
        }
        $this->flushing = true;
        $before         = $this->before;
        $created        = $this->created;
        $this->before   = [];
        $this->created  = [];

        try {
            $groups = [];
            foreach (array_chunk(array_keys($before + $created), self::CHUNK) as $ids) {
                $this->compare($ids, $before, $created, $groups);
            }
            foreach ($groups as $groupId => [$from, $to]) {
                $this->store(TransactionGroup::class, $groupId, 'update_group_title', $from, $to);
            }
        } catch (Throwable $e) {
            Log::error(sprintf('Audit log could not be written: %s', $e->getMessage()));
        } finally {
            $this->flushing = false;
        }
    }

    private function compare(array $ids, array $before, array $created, array &$groups): void
    {
        $after = $this->snapshot->take($ids);
        foreach ($ids as $journalId) {
            $new = $after[$journalId] ?? null;
            if (array_key_exists($journalId, $created)) {
                if (null !== $new && !$new['deleted']) {
                    $this->store(TransactionJournal::class, $journalId, 'create', null, $new['description']);
                }

                continue;
            }
            $old = unserialize($before[$journalId], ['allowed_classes' => false]);
            foreach (JournalDiff::between($old, $new) as [$action, $from, $to]) {
                $this->store(TransactionJournal::class, $journalId, $action, $from, $to);
            }
            if (null !== $new && !$new['deleted'] && $old['group_id'] === $new['group_id'] && $old['group_title'] !== $new['group_title']) {
                $groups[$new['group_id']] = [$old['group_title'], $new['group_title']];
            }
        }
    }

    /**
     * @return array<int, int>
     */
    private function journalsOfInsert(string $table, string $sql, array $bindings): array
    {
        // a new journal or group is picked up by the "created" event of the model.
        if ('transaction_journals' === $table || 'transaction_groups' === $table) {
            return [];
        }
        if (1 !== preg_match('/\(([^)]*)\)\s*values/i', $sql, $match)) {
            return [];
        }
        $columns = array_map(static fn (string $column): string => trim($column, " `\"[]"), explode(',', $match[1]));
        $rows    = [];
        foreach (array_chunk(array_values($bindings), count($columns)) as $values) {
            if (count($values) === count($columns)) {
                $rows[] = (object) array_combine($columns, $values);
            }
        }

        return $this->journalsOfRows($table, $rows);
    }

    /**
     * @return array<int, int>
     */
    private function journalsOfRows(string $table, array $rows): array
    {
        $ids   = [];
        $links = [];
        foreach ($rows as $row) {
            if ('journal_links' === $table) {
                $ids[] = (int) $row->source_id;
                $ids[] = (int) $row->destination_id;

                continue;
            }
            $columns = self::TABLES[$table];
            if ('notes' === $table && TransactionJournalLink::class === $row->noteable_type) {
                $links[] = (int) $row->noteable_id;

                continue;
            }
            if (2 === count($columns) && TransactionJournal::class !== $row->{$columns[1]}) {
                continue;
            }
            $ids[] = (int) $row->{$columns[0]};
        }
        foreach (array_chunk($links, self::CHUNK) as $chunk) {
            foreach (DB::table('journal_links')->whereIn('id', $chunk)->get(['source_id', 'destination_id']) as $link) {
                $ids[] = (int) $link->source_id;
                $ids[] = (int) $link->destination_id;
            }
        }
        if ('transaction_groups' === $table && [] !== $ids) {
            return DB::table('transaction_journals')->whereIn('transaction_group_id', $ids)->whereNull('deleted_at')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        }

        return $ids;
    }

    /**
     * Finds the rows an update or delete is about to change, by selecting with its own "where".
     *
     * @return array<int, int>
     */
    private function journalsOfWhere(string $table, string $verb, string $sql, array $bindings, Connection $connection): array
    {
        $parts = preg_split('/\swhere\s/i', $sql, 2);
        $head  = $parts[0];
        if ('update' === $verb) {
            preg_match_all('/[`"\[]?(\w+)[`"\]]?\s*=/', (string) preg_replace('/^.*?\sset\s/is', '', $head), $columns);
            if ([] === array_diff($columns[1], self::IGNORED_COLUMNS)) {
                return [];
            }
        }
        $query = sprintf('select distinct %s from %s', implode(', ', self::TABLES[$table]), $connection->getQueryGrammar()->wrapTable($table));
        if (2 === count($parts)) {
            $query .= ' where '.$parts[1];
        }
        // the values for "set" come first and are not needed here.
        $values = array_slice(array_values($bindings), substr_count($head, '?'));

        return $this->journalsOfRows($table, $connection->select($query, $values));
    }

    private function store(string $type, int $id, string $action, mixed $before, mixed $after): void
    {
        $user                   = auth()->user();
        $changer                = $this->changer ?? $user;

        $entry                  = new AuditLogEntry();
        $entry->auditable_type  = $type;
        $entry->auditable_id    = $id;
        $entry->changer_type    = null === $changer ? self::SYSTEM : $changer->getMorphClass();
        $entry->changer_id      = null === $changer ? 0 : $changer->getKey();
        $entry->action          = $action;
        $entry->before          = $before;
        $entry->after           = $after;
        $entry->via             = match (true) {
            null === $user                   => 'system',
            null !== request()->bearerToken() => 'api',
            default                          => 'web',
        };
        $entry->save();
    }

    /**
     * @param array<int, int> $journalIds
     */
    private function watch(array $journalIds): void
    {
        $new = [];
        foreach (array_unique($journalIds) as $journalId) {
            if (!array_key_exists($journalId, $this->before) && !array_key_exists($journalId, $this->created)) {
                $new[] = $journalId;
            }
        }
        foreach (array_chunk($new, self::CHUNK) as $ids) {
            foreach ($this->snapshot->take($ids) as $journalId => $state) {
                $this->before[$journalId] = serialize($state);
            }
        }
    }
}
