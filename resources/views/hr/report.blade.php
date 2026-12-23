@extends('layouts.app')
@section('title', 'HR report')
@section('content')
    <div class="grid gap-4 md:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Employees</p><p class="text-2xl font-semibold">{{ $employees }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Pending leave</p><p class="text-2xl font-semibold">{{ $pendingLeaves }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Draft payroll</p><p class="text-2xl font-semibold">{{ $draftPayroll }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Paid salaries</p><p class="text-2xl font-semibold">{{ number_format($paidPayroll, 2) }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Employee</th><th>Month</th><th>Net</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $payroll)
                <tr><td>{{ $payroll->employee?->fullName() }}</td><td>{{ $payroll->salary_month }}</td><td>{{ number_format($payroll->net_salary, 2) }}</td><td>{{ ucfirst($payroll->status) }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No payroll history.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
