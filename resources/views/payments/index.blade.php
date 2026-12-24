@extends('layouts.app')
@section('title', 'Online payments')
@section('content')
    @unless ($jazzcashConfigured && $easypaisaConfigured)
        <div class="erp-card mb-4 border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            @unless ($jazzcashConfigured)
                JazzCash is awaiting configuration. Set <code>JAZZCASH_MERCHANT_ID</code>, <code>JAZZCASH_PASSWORD</code>, and <code>JAZZCASH_INTEGRITY_SALT</code> in the environment.
            @endunless
            @unless ($easypaisaConfigured)
                EasyPaisa is awaiting configuration. Set <code>EASYPAISA_STORE_ID</code> and <code>EASYPAISA_HASH_KEY</code>.
            @endunless
            Payments are never marked successful until a verified gateway response is received.
        </div>
    @endunless

    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search reference">
        <select class="erp-input w-40" name="status">
            <option value="">All statuses</option>
            @foreach (['pending','paid','failed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="erp-btn-secondary" type="submit">Filter</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Reference</th><th>Invoice</th><th>Amount</th><th>Gateway</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->merchant_reference }}</td>
                    <td>{{ $transaction->invoice?->invoice_no }} · {{ $transaction->invoice?->student?->fullName() }}</td>
                    <td>{{ number_format($transaction->amount, 2) }}</td>
                    <td>{{ strtoupper($transaction->gateway) }}</td>
                    <td>{{ ucfirst($transaction->status) }}</td>
                    <td class="text-right">
                        @if ($transaction->status === 'paid')
                            <form method="POST" action="{{ route('payments.refund', $transaction) }}" class="flex justify-end gap-2">
                                @csrf
                                <input type="hidden" name="amount" value="{{ $transaction->amount }}">
                                <input class="erp-input w-40" name="reason" placeholder="Refund reason" required>
                                <button class="erp-btn-secondary" type="submit">Request refund</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No online payment transactions.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection
