<?php

namespace App\Services;

use App\Models\FeePayment;
use App\Models\HrPayroll;

class FinancialSummaryService
{
    public function __construct(private AccountingService $accounting)
    {
    }

    public function summary(): array
    {
        $trial = $this->accounting->trialBalance();
        $journalIncome = collect($trial)->filter(fn ($row) => $row['account']->type === 'income')->sum(fn ($row) => $row['credit'] - $row['debit']);
        $journalExpense = collect($trial)->filter(fn ($row) => $row['account']->type === 'expense')->sum(fn ($row) => $row['debit'] - $row['credit']);
        $feeCollections = (float) FeePayment::query()->sum('amount');
        $salaryExpenses = (float) HrPayroll::query()->whereIn('status', ['approved', 'paid'])->sum('net_salary');

        $income = $journalIncome + $feeCollections;
        $expense = $journalExpense + $salaryExpenses;
        $net = $income - $expense;

        return [
            'trial' => $trial,
            'journal_income' => $journalIncome,
            'journal_expense' => $journalExpense,
            'fee_collections' => $feeCollections,
            'salary_expenses' => $salaryExpenses,
            'income' => $income,
            'expense' => $expense,
            'profit' => $net > 0 ? $net : 0,
            'loss' => $net < 0 ? abs($net) : 0,
            'net' => $net,
            'assets' => collect($trial)->filter(fn ($row) => $row['account']->type === 'asset')->sum('balance'),
            'liabilities' => collect($trial)->filter(fn ($row) => $row['account']->type === 'liability')->sum(fn ($row) => $row['credit'] - $row['debit']),
            'equity' => collect($trial)->filter(fn ($row) => $row['account']->type === 'equity')->sum(fn ($row) => $row['credit'] - $row['debit']) + $net,
        ];
    }
}
