<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FinancialYear;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingService
{
    public function createJournal(string $date, string $memo, array $lines, bool $post = false): Journal
    {
        return DB::transaction(function () use ($date, $memo, $lines, $post) {
            $year = FinancialYear::query()
                ->whereDate('starts_on', '<=', $date)
                ->whereDate('ends_on', '>=', $date)
                ->first();

            if ($year?->is_closed) {
                throw new InvalidArgumentException('The financial year is closed.');
            }

            $debit = collect($lines)->sum(fn ($line) => (float) ($line['debit'] ?? 0));
            $credit = collect($lines)->sum(fn ($line) => (float) ($line['credit'] ?? 0));
            if (abs($debit - $credit) > 0.009 || $debit <= 0) {
                throw new InvalidArgumentException('Journal debit and credit totals must match and be greater than zero.');
            }

            $journal = Journal::query()->create([
                'financial_year_id' => $year?->id,
                'journal_no' => 'JV-'.strtoupper(Str::random(8)),
                'entry_date' => $date,
                'memo' => $memo,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $account = Account::query()->findOrFail($line['account_id']);
                $journal->lines()->create([
                    'account_id' => $account->id,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'description' => $line['description'] ?? $memo,
                ]);
            }

            if ($post) {
                $this->post($journal);
            }

            return $journal->fresh('lines');
        });
    }

    public function post(Journal $journal): void
    {
        if ($journal->status !== 'draft') {
            throw new InvalidArgumentException('Only draft journals can be posted.');
        }

        $journal->update(['status' => 'posted', 'posted_at' => now()]);
    }

    public function reverse(Journal $journal): Journal
    {
        if ($journal->status !== 'posted') {
            throw new InvalidArgumentException('Only posted journals can be reversed.');
        }

        $lines = $journal->lines->map(fn ($line) => [
            'account_id' => $line->account_id,
            'debit' => $line->credit,
            'credit' => $line->debit,
            'description' => 'Reversal of '.$journal->journal_no,
        ])->all();

        $reversal = $this->createJournal(now()->toDateString(), 'Reversal of '.$journal->journal_no, $lines, true);
        $journal->update(['status' => 'reversed', 'reversed_journal_id' => $reversal->id]);

        return $reversal;
    }

    public function trialBalance(): array
    {
        return Account::query()->orderBy('code')->get()->map(function (Account $account) {
            $debit = (float) $account->lines()->whereHas('journal', fn ($q) => $q->whereIn('status', ['posted', 'reversed']))->sum('debit');
            $credit = (float) $account->lines()->whereHas('journal', fn ($q) => $q->whereIn('status', ['posted', 'reversed']))->sum('credit');

            return [
                'account' => $account,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $debit - $credit,
            ];
        })->all();
    }
}
