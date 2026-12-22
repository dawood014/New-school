<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $parent->fullName() }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">{{ $parent->fullName() }}</h1>
    <p>{{ ucfirst($parent->relation) }} · {{ $parent->phone }} · {{ $parent->email ?: '—' }}</p>
    <p class="mt-2 text-sm">{{ $parent->address ?: 'No address recorded' }}</p>
    <h2 class="mt-6 font-semibold">Linked students</h2>
    <ul class="mt-2 text-sm">@foreach ($parent->students as $student)<li>{{ $student->fullName() }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }}</li>@endforeach</ul>
    <script>window.print()</script>
</body>
</html>
