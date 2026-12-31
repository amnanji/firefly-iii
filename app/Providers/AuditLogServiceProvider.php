<?php

/*
 * AuditLogServiceProvider.php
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

namespace FireflyIII\Providers;

use FireflyIII\Models\TransactionJournal;
use FireflyIII\Support\AuditLog\AuditRecorder;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Database\Connection;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Connects the audit log to the database, and says when a piece of work is done.
 */
final class AuditLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DB::connection()->beforeExecuting(function (string $query, array $bindings, Connection $connection): void {
            $this->app->make(AuditRecorder::class)->beforeQuery($query, $bindings, $connection);
        });
        TransactionJournal::created(function (TransactionJournal $journal): void {
            $this->app->make(AuditRecorder::class)->created((int) $journal->id);
        });

        $flush = fn () => $this->app->make(AuditRecorder::class)->flush();
        $this->app->terminating($flush);
        Event::listen([JobProcessed::class, JobFailed::class, CommandFinished::class], $flush);
    }

    #[Override]
    public function register(): void
    {
        $this->app->singleton(AuditRecorder::class);
    }
}
