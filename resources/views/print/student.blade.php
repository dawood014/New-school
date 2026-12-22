<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $student->fullName() }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">{{ $student->fullName() }}</h1>
    <p>{{ $student->admission_no }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }} · {{ ucfirst($student->status) }}</p>
    <p class="mt-2 text-sm">Parent: {{ $student->parentGuardian?->fullName() ?? '—' }} · Phone: {{ $student->phone ?: '—' }}</p>
    <h2 class="mt-6 font-semibold">Academic history</h2>
    <ul class="mt-2 text-sm">@foreach ($student->histories as $history)<li>{{ ucfirst($history->action) }} · {{ $history->created_at->format('d M Y') }} · {{ $history->notes }}</li>@endforeach</ul>
    <h2 class="mt-6 font-semibold">Fees</h2>
    <ul class="mt-2 text-sm">@foreach ($student->invoices as $invoice)<li>{{ $invoice->invoice_no }} · {{ $invoice->billing_month }} · {{ ucfirst($invoice->status) }}</li>@endforeach</ul>
    <h2 class="mt-6 font-semibold">Results</h2>
    <ul class="mt-2 text-sm">@foreach ($student->results as $result)<li>{{ $result->examination?->name }} · {{ $result->percentage }}% · {{ $result->grade }}</li>@endforeach</ul>
    <script>window.print()</script>
</body>
</html>
