@extends('layouts.app')
@section('title', $invoice->invoice_no)
@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="erp-card p-6 xl:col-span-2">
            <h3 class="text-xl font-semibold">{{ $invoice->student?->fullName() }}</h3>
            <p class="text-sm text-slate-500">{{ $invoice->student?->schoolClass?->name }} · {{ $invoice->billing_month }}</p>
            <table class="erp-table mt-4">
                <thead><tr><th>Item</th><th>Amount</th></tr></thead>
                <tbody>
                @foreach ($invoice->items as $item)
                    <tr><td>{{ $item->description }}</td><td>{{ number_format($item->amount, 2) }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <p class="mt-4 text-sm">Subtotal {{ number_format($invoice->subtotal, 2) }} · Discount {{ number_format($invoice->discount, 2) }} · Scholarship {{ number_format($invoice->scholarship, 2) }}</p>
            <p class="mt-1 font-semibold">Balance {{ number_format($invoice->balance(), 2) }} · {{ ucfirst($invoice->status) }}</p>
            <h4 class="mt-6 font-semibold">Receipts</h4>
            <ul class="mt-2 text-sm">
                @forelse ($invoice->payments as $payment)
                    <li>{{ $payment->receipt_no }} · {{ number_format($payment->amount, 2) }} · {{ $payment->payment_date->format('d M Y') }} · {{ $payment->method }}</li>
                @empty
                    <li class="text-slate-500">No payments recorded.</li>
                @endforelse
            </ul>
        </div>
        @if (auth()->user()->hasPermission('fees.manage') && $invoice->balance() > 0)
            <form method="POST" action="{{ route('fees.pay', $invoice) }}" class="erp-card space-y-3 p-5">
                @csrf
                <h3 class="font-semibold">Record payment</h3>
                <input class="erp-input" type="number" step="0.01" name="amount" value="{{ $invoice->balance() }}" required>
                <select class="erp-input" name="method"><option value="cash">Cash</option><option value="bank">Bank</option><option value="card">Card</option><option value="online">Online</option></select>
                <input class="erp-input" name="notes" placeholder="Notes">
                <button class="erp-btn w-full">Save payment</button>
            </form>
        @endif
        @if ($invoice->balance() > 0 && (auth()->user()->hasRole(['student', 'parent']) || auth()->user()->hasPermission('fees.manage')))
            <form method="POST" action="{{ route('payments.start', $invoice) }}" class="erp-card mt-4 space-y-3 p-5">
                @csrf
                <h3 class="font-semibold">Pay online</h3>
                <p class="text-sm text-slate-500">Card or wallet details are entered on the payment provider, not in this school system. Payment is recorded only after a verified gateway response.</p>
                <select class="erp-input" name="gateway">
                    <option value="jazzcash">JazzCash</option>
                    <option value="easypaisa">EasyPaisa</option>
                </select>
                <input class="erp-input" type="number" step="0.01" name="amount" value="{{ $invoice->balance() }}" required>
                <button class="erp-btn w-full">Pay online</button>
            </form>
        @endif
    </div>
@endsection
