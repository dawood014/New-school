@extends('layouts.app')
@section('title', 'Fee management')
@section('content')
    <div class="mb-4 grid gap-4 md:grid-cols-2">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Collected</p><p class="text-2xl font-semibold">{{ number_format($collected, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Pending invoices</p><p class="text-2xl font-semibold">{{ $pending }}</p></div>
    </div>

    @if (auth()->user()->hasPermission('fees.manage'))
        <div class="grid gap-4 xl:grid-cols-3">
            <form method="POST" action="{{ route('fees.types.store') }}" class="erp-card space-y-3 p-5">
                @csrf<h3 class="font-semibold">Fee type</h3>
                <input class="erp-input" name="name" placeholder="Name" required>
                <input class="erp-input" name="code" placeholder="Code" required>
                <button class="erp-btn">Save type</button>
            </form>
            <form method="POST" action="{{ route('fees.structures.store') }}" class="erp-card space-y-3 p-5">
                @csrf<h3 class="font-semibold">Fee structure</h3>
                <select class="erp-input" name="academic_session_id">@foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select>
                <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
                <select class="erp-input" name="fee_type_id">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
                <input class="erp-input" type="number" step="0.01" name="amount" placeholder="Amount" required>
                <select class="erp-input" name="frequency"><option value="monthly">Monthly</option><option value="term">Term</option><option value="yearly">Yearly</option><option value="one_time">One time</option></select>
                <input class="erp-input" type="number" name="due_day" value="10">
                <button class="erp-btn">Save structure</button>
            </form>
            <form method="POST" action="{{ route('fees.generate') }}" class="erp-card space-y-3 p-5">
                @csrf<h3 class="font-semibold">Generate invoices</h3>
                <select class="erp-input" name="academic_session_id">@foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select>
                <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
                <input class="erp-input" type="month" name="billing_month" value="{{ now()->format('Y-m') }}" required>
                <input class="erp-input" type="number" step="0.01" name="discount" placeholder="Discount">
                <input class="erp-input" type="number" step="0.01" name="scholarship" placeholder="Scholarship">
                <button class="erp-btn">Generate</button>
            </form>
        </div>
    @endif

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Month</th><th>Total</th><th>Paid</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->student?->fullName() }}</td>
                    <td>{{ $invoice->billing_month }}</td>
                    <td>{{ number_format($invoice->total_amount, 2) }}</td>
                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                    <td><a class="text-blue-600" href="{{ route('fees.show', $invoice) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No invoices yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
