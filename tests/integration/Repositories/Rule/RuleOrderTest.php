<?php

declare(strict_types=1);

namespace Tests\integration\Repositories\Rule;

use FireflyIII\Models\Rule;
use FireflyIII\Models\RuleGroup;
use FireflyIII\Repositories\Rule\RuleRepositoryInterface;
use FireflyIII\User;
use Override;
use Tests\integration\TestCase;

/**
 * @group integration
 *
 * @internal
 *
 * @coversNothing
 */
final class RuleOrderTest extends TestCase
{
    private RuleGroup $first;
    private RuleRepositoryInterface $repository;
    private RuleGroup $second;
    private User $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->user       = $this->createAuthenticatedUser();
        $this->actingAs($this->user);
        $this->repository = app(RuleRepositoryInterface::class);
        $this->repository->setUser($this->user);
        $this->first      = $this->group('First', ['A', 'B', 'C']);
        $this->second     = $this->group('Second', ['X', 'Y', 'Z']);
    }

    public function testMoveToAnotherGroupKeepsBothOrders(): void
    {
        // from the top, the middle and the bottom, to the top, the middle and past the end.
        foreach (['X' => [1, ['X', 'A', 'B', 'C']], 'Y' => [2, ['A', 'Y', 'B', 'C']], 'Z' => [99, ['A', 'B', 'C', 'Z']]] as $title => [$order, $expected]) {
            $rule = $this->rule($title);
            $this->repository->moveRule($rule, $this->first, $order);
            $this->assertOrder($this->first, $expected);
            $this->repository->moveRule($rule, $this->second, ['X' => 1, 'Y' => 2, 'Z' => 3][$title]);
            $this->assertOrder($this->first, ['A', 'B', 'C']);
            $this->assertOrder($this->second, ['X', 'Y', 'Z']);
        }
    }

    public function testMoveWithinAGroup(): void
    {
        $this->repository->moveRule($this->rule('A'), $this->first, 3);
        $this->assertOrder($this->first, ['B', 'C', 'A']);
        $this->repository->moveRule($this->rule('A'), $this->first, 1);
        $this->assertOrder($this->first, ['A', 'B', 'C']);
    }

    public function testUpdateMovesGroup(): void
    {
        $this->repository->update($this->rule('X'), ['rule_group_id' => $this->first->id]);
        $this->assertOrder($this->first, ['A', 'B', 'C', 'X']);
        $this->assertOrder($this->second, ['Y', 'Z']);

        $this->repository->update($this->rule('Z'), ['rule_group_id' => $this->first->id, 'order' => 2]);
        $this->assertOrder($this->first, ['A', 'Z', 'B', 'C', 'X']);
        $this->assertOrder($this->second, ['Y']);
    }

    private function assertOrder(RuleGroup $group, array $titles): void
    {
        $rules = Rule::query()->where('rule_group_id', $group->id)->orderBy('order')->get();
        $this->assertSame($titles, $rules->pluck('title')->all());
        $this->assertSame(range(1, count($titles)), $rules->map(static fn (Rule $rule): int => (int) $rule->order)->all());
    }

    private function group(string $title, array $rules): RuleGroup
    {
        $owner = ['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id];
        $group = RuleGroup::create($owner + ['title' => $title, 'order' => 1, 'active' => true, 'stop_processing' => false]);
        foreach ($rules as $index => $rule) {
            Rule::create($owner + ['rule_group_id' => $group->id, 'title' => $rule, 'order' => $index + 1, 'active' => true, 'strict' => true, 'stop_processing' => false]);
        }

        return $group;
    }

    private function rule(string $title): Rule
    {
        return Rule::query()->where('user_id', $this->user->id)->where('title', $title)->firstOrFail();
    }
}
