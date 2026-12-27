<?php

/*
 * ObjectGroupFilterTest.php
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

use FireflyIII\Enums\AccountTypeEnum;
use Closure;
use FireflyIII\Models\Account;
use FireflyIII\Models\Bill;
use FireflyIII\Models\Category;
use FireflyIII\Models\ObjectGroup;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Bill\BillRepositoryInterface;
use FireflyIII\Repositories\Category\CategoryRepositoryInterface;
use FireflyIII\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\integration\TestCase;

/**
 * The list pages reload one group at a time with filter[object_group_id].
 *
 * @internal
 *
 * @covers \FireflyIII\Repositories\Account\AccountRepository
 * @covers \FireflyIII\Repositories\Bill\BillRepository
 * @covers \FireflyIII\Repositories\Category\CategoryRepository
 */
final class ObjectGroupFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    public function testFiltersAccountsByGroup(): void
    {
        $make = fn (): Account => Account::factory()->for($this->user)->withType(AccountTypeEnum::ASSET)->create(['user_group_id' => $this->user->user_group_id]);
        $query = fn (array $filter) => $this->repository(AccountRepositoryInterface::class)->getAccountsByType([AccountTypeEnum::ASSET->value], [], $filter);
        $this->assertFilters($query, 'accounts', $make(), $make());
    }

    public function testFiltersCategoriesByGroup(): void
    {
        $make = fn (string $name): Category => Category::create(['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id, 'name' => $name]);
        $query = fn (array $filter) => $this->repository(CategoryRepositoryInterface::class)->getCategories([], $filter);
        $this->assertFilters($query, 'categories', $make('Grouped'), $make('Loose'));
    }

    public function testFiltersSubscriptionsByGroup(): void
    {
        $make = fn (string $name): Bill => Bill::create([
            'user_id'       => $this->user->id,
            'user_group_id' => $this->user->user_group_id,
            'name'          => $name,
            'match'         => $name,
            'amount_min'    => '1',
            'amount_max'    => '2',
            'date'          => '2025-01-01',
            'repeat_freq'   => 'monthly',
            'skip'          => 0,
            'automatch'     => true,
            'active'        => true,
        ]);
        $query = fn (array $filter) => $this->repository(BillRepositoryInterface::class)->getBills([], $filter);
        $this->assertFilters($query, 'bills', $make('Grouped'), $make('Loose'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createAuthenticatedUser();
        $this->actingAs($this->user);
    }

    private function assertFilters(Closure $query, string $relation, Account|Bill|Category $grouped, Account|Bill|Category $loose): void
    {
        $group = ObjectGroup::create(['title' => 'Home', 'order' => 1, 'user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id]);
        $group->{$relation}()->attach($grouped->id);

        foreach ([$group->id => $grouped->id, 0 => $loose->id] as $filter => $expected) {
            $this->assertSame([$expected], $query(['object_group_id' => (string) $filter])->pluck('id')->all());
        }
    }

    private function repository(string $interface): object
    {
        $repository = app($interface);
        $repository->setUser($this->user);

        return $repository;
    }
}
