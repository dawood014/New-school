<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Teacher Attendance Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
    </style>
</head>
<body>
    <h1>Teacher Attendance Report</h1>
    <p>Generated {{ now()->format('d M Y H:i') }}</p>
    <table>
        <thead>
            <tr>
                <th>Teacher</th>
                <th>Employee ID</th>
                <th>Department</th>
                <th>Date</th>
                <th>Status</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row->teacher?->fullName() }}</td>
                <td>{{ $row->teacher?->employee_id }}</td>
                <td>{{ $row->teacher?->hrEmployee?->department?->name ?? '—' }}</td>
                <td>{{ optional($row->attendance_date)->format('d M Y') }}</td>
                <td>{{ ucfirst($row->status) }}</td>
                <td>{{ $row->check_in ? substr((string) $row->check_in, 0, 5) : '—' }}</td>
                <td>{{ $row->check_out ? substr((string) $row->check_out, 0, 5) : '—' }}</td>
                <td>{{ $row->remarks ?: '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
