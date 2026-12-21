<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $exam->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h1>{{ $exam->title }}</h1>
    <p>{{ $exam->schoolClass?->name }} · {{ $exam->subject?->name }} · {{ $exam->exam_date->format('d M Y') }}</p>
    <table>
        <thead><tr><th>Student</th><th>Marks</th><th>Percentage</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($exam->results as $result)
            <tr>
                <td>{{ $result->student?->fullName() }}</td>
                <td>{{ $result->obtained_marks }} / {{ $result->total_marks }}</td>
                <td>{{ $result->percentage }}</td>
                <td>{{ $result->status }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
