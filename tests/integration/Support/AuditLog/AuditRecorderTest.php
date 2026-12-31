<?php

declare(strict_types=1);

namespace Tests\integration\Support\AuditLog;

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Models\Account;
use FireflyIII\Models\AccountType;
use FireflyIII\Models\AuditLogEntry;
use FireflyIII\Models\Category;
use FireflyIII\Models\Rule;
use FireflyIII\Models\RuleGroup;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Models\TransactionGroup;
use FireflyIII\Models\TransactionJournal;
use FireflyIII\Models\TransactionType;
use FireflyIII\Support\AuditLog\AuditRecorder;
use FireflyIII\User;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\integration\TestCase;

/**
 * @group integration
 *
 * @internal
 *
 * @coversNothing
 */
final class AuditRecorderTest extends TestCase
{
    private TransactionJournal $journal;
    private User $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->user    = $this->createAuthenticatedUser();
        $this->actingAs($this->user);

        $owner         = ['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id];
        $type          = AccountType::query()->where('type', AccountTypeEnum::ASSET->value)->firstOrFail();
        $source        = Account::create($owner + ['account_type_id' => $type->id, 'name' => 'Chequing', 'active' => true]);
        $destination   = Account::create($owner + ['account_type_id' => $type->id, 'name' => 'Savings', 'active' => true]);
        $currency      = TransactionCurrency::query()->firstOrFail();
        $group         = TransactionGroup::create($owner);
        $this->journal = TransactionJournal::create($owner + [
            'transaction_group_id'    => $group->id,
            'transaction_type_id'     => TransactionType::query()->where('type', TransactionTypeEnum::WITHDRAWAL->value)->firstOrFail()->id,
            'transaction_currency_id' => $currency->id,
            'description'             => 'Coffee',
            'date'                    => '2026-12-01 10:00:00',
            'order'                   => 0,
            'completed'               => true,
            'tag_count'               => 0,
        ]);
        foreach ([[$source, '-12.50'], [$destination, '12.50']] as [$account, $amount]) {
            Transaction::create(['account_id' => $account->id, 'transaction_journal_id' => $this->journal->id, 'transaction_currency_id' => $currency->id, 'amount' => $amount]);
        }
        app(AuditRecorder::class)->flush();
    }

    public function testCreationIsLoggedOnce(): void
    {
        $this->assertSame(['create'], $this->actions());
    }

    public function testQueryBuilderAndModelWritesAreLogged(): void
    {
        DB::table('transaction_journals')->where('id', $this->journal->id)->update(['description' => 'Tea']);
        $category = Category::create(['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id, 'name' => 'Drinks']);
        $this->journal->categories()->sync([$category->id]);
        Transaction::query()->where('transaction_journal_id', $this->journal->id)->where('amount', '>', 0)->update(['amount' => '20']);
        app(AuditRecorder::class)->flush();

        $this->assertEqualsCanonicalizing(['create', 'update_description', 'set_category', 'update_amount'], $this->actions());
        $entry    = AuditLogEntry::query()->where('action', 'update_description')->firstOrFail();
        $this->assertSame('Coffee', $entry->before);
        $this->assertSame('Tea', $entry->after);
        $this->assertSame(User::class, $entry->changer_type);
    }

    public function testBookkeepingColumnsAreNotAChange(): void
    {
        Transaction::query()->where('transaction_journal_id', $this->journal->id)->update(['balance_dirty' => true]);
        app(AuditRecorder::class)->flush();

        $this->assertSame(['create'], $this->actions());
    }

    public function testRuleIsNamedAsTheChanger(): void
    {
        $group = RuleGroup::create(['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id, 'title' => 'Group', 'order' => 1, 'active' => true, 'stop_processing' => false]);
        $rule  = Rule::create(['user_id' => $this->user->id, 'user_group_id' => $this->user->user_group_id, 'rule_group_id' => $group->id, 'title' => 'Rename', 'order' => 1, 'active' => true, 'stop_processing' => false, 'strict' => true]);
        app(AuditRecorder::class)->actingAs($rule, fn () => DB::table('transaction_journals')->where('id', $this->journal->id)->update(['description' => 'Tea']));

        $entry = AuditLogEntry::query()->where('action', 'update_description')->firstOrFail();
        $this->assertSame(Rule::class, $entry->changer_type);
        $this->assertSame($rule->id, $entry->changer_id);
    }

    public function testAnotherCurrencyWithTheSameSymbolIsAChange(): void
    {
        $kroner = TransactionCurrency::query()->whereIn('code', ['SEK', 'NOK'])->orderBy('code')->pluck('id', 'code');
        Transaction::query()->where('transaction_journal_id', $this->journal->id)->update(['transaction_currency_id' => $kroner['SEK']]);
        app(AuditRecorder::class)->flush();
        Transaction::query()->where('transaction_journal_id', $this->journal->id)->update(['transaction_currency_id' => $kroner['NOK']]);
        app(AuditRecorder::class)->flush();

        $entry  = AuditLogEntry::query()->where('action', 'update_amount')->orderByDesc('id')->firstOrFail();
        $this->assertSame('SEK', $entry->before['currency_code']);
        $this->assertSame('NOK', $entry->after['currency_code']);
    }

    public function testRowsLeftByAnErasedJournalDoNotLoseOtherEntries(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::table('journal_meta')->insert(['transaction_journal_id' => 999999, 'name' => 'internal_reference', 'data' => '"x"', 'hash' => 'x']);
        DB::table('journal_meta')->where('transaction_journal_id', 999999)->update(['data' => '"y"']);
        DB::table('transaction_journals')->where('id', $this->journal->id)->update(['description' => 'Tea']);
        app(AuditRecorder::class)->flush();

        $this->assertSame(['create', 'update_description'], $this->actions());
    }

    public function testDeletingKeepsTheHistory(): void
    {
        $this->journal->delete();
        app(AuditRecorder::class)->flush();

        $this->assertEqualsCanonicalizing(['create', 'delete_journal'], $this->actions());
    }

    /**
     * @return array<int, string>
     */
    private function actions(): array
    {
        return AuditLogEntry::query()->where('auditable_type', TransactionJournal::class)->where('auditable_id', $this->journal->id)->orderBy('id')->pluck('action')->all();
    }
}
