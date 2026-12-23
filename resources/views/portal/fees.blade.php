@extends('layouts.app')
@section('title', 'Fee records')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Total</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->student?->fullName() }}</td>
                    <td>{{ number_format($invoice->total_amount, 2) }}</td>
                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                    <td class="text-right">
                        <a class="text-blue-600" href="{{ route('fees.show', $invoice) }}">View / pay</a>
                        ·
                        <a class="text-blue-600" href="{{ route('fees.print', $invoice) }}" target="_blank">Print</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No fee records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
