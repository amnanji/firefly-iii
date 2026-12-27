<?php

/*
 * AccountShowRangeTest.php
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

namespace Tests\integration\Http;

use Carbon\Carbon;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\integration\TestCase;

/**
 * @internal
 *
 * @covers \FireflyIII\Http\Controllers\Account\ShowController
 */
final class AccountShowRangeTest extends TestCase
{
    use RefreshDatabase;

    public function testShowFollowsThePickedRange(): void
    {
        $this->assertRange([], '2025-03-01', '2025-03-31');
    }

    public function testShowRunsOnePeriodFromAStartDateInTheUrl(): void
    {
        $this->assertRange(['2024-10-01'], '2024-10-01', '2024-10-31');
    }

    private function assertRange(array $dates, string $start, string $end): void
    {
        $user     = $this->createAuthenticatedUser();
        $account  = Account::factory()->for($user)->withType(AccountTypeEnum::ASSET)->create(['user_group_id' => $user->user_group_id]);
        $this->withoutVite();

        $response = $this
            ->actingAs($user)
            ->withSession(['start' => Carbon::parse('2025-03-01'), 'end' => Carbon::parse('2025-03-31')])
            ->get(route('accounts.show', [$account->id, ...$dates]))
        ;

        $response->assertOk();
        $this->assertSame($start, $response->viewData('start')->format('Y-m-d'));
        $this->assertSame($end, $response->viewData('end')->format('Y-m-d'));
    }
}
