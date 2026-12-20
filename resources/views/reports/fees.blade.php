@extends('layouts.app')
@section('title', 'Fee report')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->student?->fullName() }}</td>
                    <td>{{ number_format($invoice->total_amount, 2) }}</td>
                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>{{ number_format($invoice->balance(), 2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
