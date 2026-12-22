<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $teacher->fullName() }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">{{ $teacher->fullName() }}</h1>
    <p>{{ $teacher->employee_id }} · {{ $teacher->email }} · {{ ucfirst($teacher->status) }}</p>
    <p class="mt-2 text-sm">{{ $teacher->qualification }} · {{ $teacher->specialization }}</p>
    <script>window.print()</script>
</body>
</html>
