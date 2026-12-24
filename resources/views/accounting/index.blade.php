@extends('layouts.app')
@section('title', 'Accounting')
@section('content')
    <div class="mb-4 flex justify-end"><a class="erp-btn-secondary" href="{{ route('accounting.reports') }}">Financial reports</a></div>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('accounting.categories.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Account category</h3>
            <input class="erp-input" name="name" placeholder="Category name" required>
            <select class="erp-input" name="type"><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select>
            <button class="erp-btn">Save category</button>
            @foreach ($categories as $category)
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('accounting.categories.update', $category) }}" class="flex flex-1 flex-wrap gap-2">
                        @csrf @method('PUT')
                        <input class="erp-input" name="name" value="{{ $category->name }}" required>
                        <select class="erp-input w-32" name="type">
                            @foreach (['asset','liability','equity','income','expense'] as $type)
                                <option value="{{ $type }}" @selected($category->type === $type)>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                        <button class="erp-btn-secondary">Update</button>
                    </form>
                    <form method="POST" action="{{ route('accounting.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                        @csrf @method('DELETE')
                        <button class="erp-btn-secondary">Delete</button>
                    </form>
                </div>
            @endforeach
        </form>
        <form method="POST" action="{{ route('accounting.accounts.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Chart of accounts</h3>
            <input class="erp-input" name="code" placeholder="Code" required>
            <input class="erp-input" name="name" placeholder="Account name" required>
            <select class="erp-input" name="account_category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <select class="erp-input" name="type"><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_cash" value="1"> Cash account</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_bank" value="1"> Bank account</label>
            <button class="erp-btn md:col-span-2">Save account</button>
        </form>
        <form method="POST" action="{{ route('accounting.years.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Financial year</h3>
            <input class="erp-input" name="name" required>
            <input class="erp-input" type="date" name="starts_on" required>
            <input class="erp-input" type="date" name="ends_on" required>
            <button class="erp-btn">Save year</button>
        </form>
        <form method="POST" action="{{ route('accounting.journals.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Journal entry</h3>
            <input class="erp-input" type="date" name="entry_date" value="{{ now()->toDateString() }}" required>
            <input class="erp-input" type="number" step="0.01" name="amount" required>
            <select class="erp-input" name="debit_account_id" required><option value="">Debit account</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->code }} {{ $account->name }}</option>@endforeach</select>
            <select class="erp-input" name="credit_account_id" required><option value="">Credit account</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->code }} {{ $account->name }}</option>@endforeach</select>
            <input class="erp-input md:col-span-2" name="memo" placeholder="Memo">
            <button class="erp-btn md:col-span-2">Post journal</button>
        </form>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Account</th><th>Type</th></tr></thead>
            <tbody>
            @foreach ($accounts as $account)
                <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Journal</th><th>Date</th><th>Memo</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($journals as $journal)
                <tr>
                    <td>{{ $journal->journal_no }}</td>
                    <td>{{ $journal->entry_date->format('d M Y') }}</td>
                    <td>{{ $journal->memo }}</td>
                    <td>{{ ucfirst($journal->status) }}</td>
                    <td class="text-right">@if ($journal->status === 'posted')<form method="POST" action="{{ route('accounting.journals.reverse', $journal) }}">@csrf<button class="erp-btn-secondary">Reverse</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No journals posted.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $journals->links() }}</div>
@endsection
