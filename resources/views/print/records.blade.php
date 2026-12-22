<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="p-8">
    @include('print.partials.back')
    <h1 class="text-2xl font-semibold">{{ $title }}</h1>
    <table class="erp-table mt-4">
        <thead><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($rows as $row)
            <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
    <script>window.print()</script>
</body>
</html>
