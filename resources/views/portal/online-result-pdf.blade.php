<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Online examination result</title>
    <style>body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }</style>
</head>
<body>
    <h1>{{ $result->exam?->title }}</h1>
    <p>Student: {{ $result->student?->fullName() }}</p>
    <p>Class: {{ $result->exam?->schoolClass?->name }}</p>
    <p>Subject: {{ $result->exam?->subject?->name }}</p>
    <p>Marks: {{ $result->obtained_marks }} / {{ $result->total_marks }}</p>
    <p>Percentage: {{ $result->percentage }}</p>
    <p>Grade: {{ $result->grade() }}</p>
    <p>Result: {{ $result->passed() ? 'Pass' : 'Fail' }}</p>
</body>
</html>
