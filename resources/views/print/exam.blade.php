<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $exam->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">{{ $exam->name }}</h1>
    <p>{{ $exam->academicSession?->name }} · {{ $exam->start_date->format('d M Y') }} - {{ $exam->end_date->format('d M Y') }}</p>
    <h2 class="mt-6 font-semibold">Papers</h2>
    <ul class="mt-2 text-sm">@foreach ($exam->subjects as $paper)<li>{{ $paper->schoolClass?->name }} · {{ $paper->subject?->name }}</li>@endforeach</ul>
    <h2 class="mt-6 font-semibold">Results</h2>
    <ul class="mt-2 text-sm">@foreach ($exam->results as $result)<li>{{ $result->student?->fullName() }} · {{ $result->percentage }}% · {{ $result->grade }}</li>@endforeach</ul>
    <script>window.print()</script>
</body>
</html>
