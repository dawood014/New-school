<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_posted_journal_stays_balanced_and_can_only_be_corrected_by_reversal(): void
    {
        $accountant = User::query()->where('email', 'accountant@schoolerp.local')->firstOrFail();
        $cash = Account::query()->where('code', '1000')->firstOrFail();
        $income = Account::query()->where('code', '4000')->firstOrFail();

        $this->actingAs($accountant)->post('/accounting/journals', [
            'entry_date' => '2026-12-23',
            'memo' => 'Fee collection',
            'debit_account_id' => $cash->id,
            'credit_account_id' => $income->id,
            'amount' => 1500,
        ])->assertRedirect();

        $journal = Journal::query()->firstOrFail();
        $this->assertSame('posted', $journal->status);
        $this->assertEquals(1500, (float) $journal->lines()->sum('debit'));
        $this->assertEquals(1500, (float) $journal->lines()->sum('credit'));

        $this->actingAs($accountant)->get('/accounting/reports')->assertOk()->assertSee('Trial balance')->assertSee('Profit')->assertSee('Loss');

        $this->actingAs($accountant)->post('/accounting/journals/'.$journal->id.'/reverse')->assertRedirect();
        $this->assertSame('reversed', $journal->fresh()->status);
        $this->assertSame(2, Journal::query()->count());
    }
}
