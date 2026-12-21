@extends('layouts.app')
@section('title', 'AI Fee Intelligence')
@section('content')
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Expected fees (actual)</p><p class="mt-2 text-2xl font-semibold">{{ number_format($data['expected'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Collected (actual)</p><p class="mt-2 text-2xl font-semibold">{{ number_format($data['collected'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Outstanding (actual)</p><p class="mt-2 text-2xl font-semibold">{{ number_format($data['outstanding'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Collection %</p><p class="mt-2 text-2xl font-semibold">{{ $data['collection_percent'] }}%</p></div>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">Current month collection (actual)</p>
            <p class="mt-2 text-2xl font-semibold">{{ number_format($data['current_month_collection'], 2) }}</p>
        </div>
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">Estimated monthly collection</p>
            <p class="mt-2 text-2xl font-semibold">{{ number_format($data['estimated_monthly_collection'], 2) }}</p>
            <p class="mt-2 text-xs text-amber-700">{{ $data['estimate_note'] }}</p>
        </div>
    </div>

    <div class="erp-card mt-6 p-5">
        <h3 class="font-semibold">Financial insights</h3>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700">
            @foreach ($data['insights'] as $insight)
                <li>{{ $insight }}</li>
            @endforeach
        </ul>
    </div>

    @foreach ($data['overdue_groups'] as $label => $invoices)
        <div class="erp-card mt-6 overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Overdue {{ $label }}</div>
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Student</th><th>Due</th><th>Balance</th><th></th></tr></thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->invoice_no }}</td>
                        <td>{{ $invoice->student?->fullName() }}</td>
                        <td>{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td>{{ number_format($invoice->balance(), 2) }}</td>
                        <td>
                            <form method="POST" action="{{ route('ai.fees.remind', $invoice) }}">
                                @csrf
                                <button class="text-blue-600">Draft reminder</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">No invoices in this group.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="erp-card overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Unpaid invoices</div>
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Student</th><th>Balance</th></tr></thead>
                <tbody>
                @forelse ($data['unpaid'] as $invoice)
                    <tr><td>{{ $invoice->invoice_no }}</td><td>{{ $invoice->student?->fullName() }}</td><td>{{ number_format($invoice->balance(), 2) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-500">No unpaid invoices.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="erp-card overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Partially paid invoices</div>
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Student</th><th>Balance</th></tr></thead>
                <tbody>
                @forelse ($data['partial'] as $invoice)
                    <tr><td>{{ $invoice->invoice_no }}</td><td>{{ $invoice->student?->fullName() }}</td><td>{{ number_format($invoice->balance(), 2) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-500">No partial invoices.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Reminder drafts</div>
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Message</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($reminders as $reminder)
                <tr>
                    <td>{{ $reminder->invoice?->student?->fullName() }}</td>
                    <td>{{ $reminder->message }}</td>
                    <td>{{ $reminder->status }}</td>
                    <td>
                        @if ($reminder->status === 'draft')
                            <form method="POST" action="{{ route('ai.fees.reminders.approve', $reminder) }}">@csrf<button class="text-blue-600">Approve</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No reminders drafted.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
