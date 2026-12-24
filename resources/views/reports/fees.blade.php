@extends('layouts.app')
@section('title', 'Fee report')
@section('content')
    <form method="GET" class="erp-card mb-4 grid gap-3 p-4 md:grid-cols-3 xl:grid-cols-6">
        <input class="erp-input" name="search" value="{{ request('search') }}" placeholder="Student or invoice">
        <select class="erp-input" name="student_id">
            <option value="">All students</option>
            @foreach ($students as $student)
                <option value="{{ $student->id }}" @selected((string) request('student_id') === (string) $student->id)>{{ $student->fullName() }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="class_id">
            <option value="">All classes</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="status">
            <option value="">All statuses</option>
            @foreach (['unpaid','partial','paid'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <input class="erp-input" type="date" name="from" value="{{ request('from') }}">
        <input class="erp-input" type="date" name="to" value="{{ request('to') }}">
        <button class="erp-btn-secondary md:col-span-3 xl:col-span-6" type="submit">Filter fee records</button>
    </form>
    <div class="mb-4 grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Invoiced</p><p class="text-2xl font-semibold">{{ number_format($totals['invoiced'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Collected</p><p class="text-2xl font-semibold">{{ number_format($totals['paid'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Outstanding</p><p class="text-2xl font-semibold">{{ number_format($totals['balance'], 2) }}</p></div>
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Class</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->student?->fullName() }}</td>
                    <td>{{ $invoice->student?->schoolClass?->name }}</td>
                    <td>{{ number_format($invoice->total_amount, 2) }}</td>
                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>{{ number_format($invoice->balance(), 2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('fees.show', $invoice), 'icon' => '👁', 'permission' => 'fees.view'],
                            ['label' => 'Print', 'url' => route('fees.print', $invoice), 'icon' => '🖨', 'permission' => 'fees.view', 'target' => '_blank'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-slate-500">No fee records match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
