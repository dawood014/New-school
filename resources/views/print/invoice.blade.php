<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_no }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">Invoice {{ $invoice->invoice_no }}</h1>
    <p>{{ $invoice->student?->fullName() }} · {{ $invoice->billing_month }} · {{ ucfirst($invoice->status) }}</p>
    <table class="erp-table mt-4">
        <thead><tr><th>Item</th><th>Amount</th></tr></thead>
        <tbody>@foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td>{{ number_format($item->amount, 2) }}</td></tr>@endforeach</tbody>
    </table>
    <p class="mt-4">Paid {{ number_format($invoice->paid_amount, 2) }} · Balance {{ number_format($invoice->balance(), 2) }}</p>
    <script>window.print()</script>
</body>
</html>
