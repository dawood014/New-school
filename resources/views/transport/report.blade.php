@extends('layouts.app')
@section('title', 'Transport report')
@section('content')
    <div class="grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Vehicles</p><p class="text-2xl font-semibold">{{ $vehicles }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Routes</p><p class="text-2xl font-semibold">{{ $routes }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Assigned students</p><p class="text-2xl font-semibold">{{ $assigned }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Unpaid transport fees</p><p class="text-2xl font-semibold">{{ number_format($unpaid, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Maintenance cost</p><p class="text-2xl font-semibold">{{ number_format($maintenance, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fuel cost</p><p class="text-2xl font-semibold">{{ number_format($fuel, 2) }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Route</th><th>Month</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($feeRows as $fee)
                <tr><td>{{ $fee->student?->fullName() }}</td><td>{{ $fee->route?->name }}</td><td>{{ $fee->billing_month }}</td><td>{{ number_format($fee->amount, 2) }}</td><td>{{ ucfirst($fee->status) }}</td></tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No fee records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $feeRows->links() }}</div>
@endsection
