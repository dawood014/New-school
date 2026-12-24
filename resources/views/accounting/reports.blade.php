@extends('layouts.app')
@section('title', 'Financial reports')
@section('content')
    <div class="grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Income</p><p class="text-2xl font-semibold">{{ number_format($income, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Expenses</p><p class="text-2xl font-semibold">{{ number_format($expense, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Profit</p><p class="text-2xl font-semibold">{{ number_format($profit, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Loss</p><p class="text-2xl font-semibold">{{ number_format($loss, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fee collections</p><p class="text-2xl font-semibold">{{ number_format($fee_collections, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Approved / paid salaries</p><p class="text-2xl font-semibold">{{ number_format($salary_expenses, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Assets</p><p class="text-2xl font-semibold">{{ number_format($assets, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Liabilities</p><p class="text-2xl font-semibold">{{ number_format($liabilities, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Equity</p><p class="text-2xl font-semibold">{{ number_format($equity, 2) }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <h3 class="p-4 font-semibold">Trial balance</h3>
        <table class="erp-table">
            <thead><tr><th>Account</th><th>Debit</th><th>Credit</th></tr></thead>
            <tbody>
            @foreach ($trial as $row)
                <tr><td>{{ $row['account']->code }} {{ $row['account']->name }}</td><td>{{ number_format($row['debit'], 2) }}</td><td>{{ number_format($row['credit'], 2) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
