<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountCategory;
use App\Models\FinancialYear;
use App\Models\Journal;
use App\Services\AccountingService;
use App\Services\FinancialSummaryService;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountingController extends Controller
{
    public function __construct(
        private AccountingService $accounting,
        private FinancialSummaryService $finance,
    ) {
    }

    public function index(): View
    {
        return view('accounting.index', [
            'accounts' => Account::query()->with('category')->orderBy('code')->get(),
            'categories' => AccountCategory::query()->orderBy('name')->get(),
            'years' => FinancialYear::query()->latest('starts_on')->get(),
            'journals' => Journal::query()->with('lines.account')->latest()->paginate(15),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_category_id' => ['required', 'exists:account_categories,id'],
            'code' => ['required', 'string', 'max:20', SchoolUnique::rule('accounts', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:asset,liability,equity,income,expense'],
            'is_cash' => ['nullable', 'boolean'],
            'is_bank' => ['nullable', 'boolean'],
        ]);
        Account::query()->create($data + [
            'is_cash' => $request->boolean('is_cash'),
            'is_bank' => $request->boolean('is_bank'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Account saved.');
    }

    public function storeYear(Request $request): RedirectResponse
    {
        FinancialYear::query()->create($request->validate([
            'name' => ['required', 'string', 'max:40', SchoolUnique::rule('financial_years', 'name')],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]));

        return back()->with('success', 'Financial year saved.');
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'memo' => ['nullable', 'string', 'max:180'],
            'debit_account_id' => ['required', 'exists:accounts,id'],
            'credit_account_id' => ['required', 'exists:accounts,id', 'different:debit_account_id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $this->accounting->createJournal($data['entry_date'], $data['memo'] ?? 'Journal entry', [
                ['account_id' => $data['debit_account_id'], 'debit' => $data['amount'], 'credit' => 0],
                ['account_id' => $data['credit_account_id'], 'debit' => 0, 'credit' => $data['amount']],
            ], true);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Journal posted.');
    }

    public function reverse(Journal $journal): RedirectResponse
    {
        try {
            $this->accounting->reverse($journal->load('lines'));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Journal reversed.');
    }

    public function reports(): View
    {
        $summary = $this->finance->summary();

        return view('accounting.reports', $summary + [
            'cashbook' => Journal::query()->with('lines.account')->where('status', 'posted')->whereHas('lines.account', fn ($q) => $q->where('is_cash', true)->orWhere('is_bank', true))->latest()->limit(20)->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        AccountCategory::query()->create($request->validate([
            'name' => ['required', 'string', 'max:100', SchoolUnique::rule('account_categories', 'name')],
            'type' => ['required', 'in:asset,liability,equity,income,expense'],
        ]));

        return back()->with('success', 'Category saved.');
    }

    public function updateCategory(Request $request, AccountCategory $category): RedirectResponse
    {
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:100', SchoolUnique::rule('account_categories', 'name', $category->id)],
            'type' => ['required', 'in:asset,liability,equity,income,expense'],
        ]));

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(AccountCategory $category): RedirectResponse
    {
        if ($category->accounts()->exists()) {
            return back()->with('error', 'This category still has accounts and cannot be deleted.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
