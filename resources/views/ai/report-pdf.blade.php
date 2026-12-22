@php
    $payload = $report->payload ?? [];
    $type = $report->type;
    $summary = $report->summary;
    $summary = \App\Support\PublicCopy::clean($summary ?? '');
    if (is_string($summary) && str_contains($summary, 'OpenAI is not configured')) {
        $summary = 'This report is calculated from stored school records.';
    }
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f8fafc; }
        .muted { color: #64748b; }
        .cards td { width: 25%; }
    </style>
</head>
<body>
    <h1>{{ $report->title }}</h1>
    <p class="muted">Generated {{ $report->created_at->format('d M Y H:i') }}. Figures are taken from stored school records.</p>
    <h2>Summary</h2>
    <p>{{ $summary }}</p>

    @if ($type === 'student')
        <h2>Student details</h2>
        <table>
            <tr><th>Student</th><td>{{ $payload['student'] ?? '—' }}</td><th>Class</th><td>{{ $payload['class'] ?? '—' }} {{ $payload['section'] ?? '' }}</td></tr>
            <tr><th>Present</th><td>{{ $payload['attendance']['present'] ?? 0 }}</td><th>Absent</th><td>{{ $payload['attendance']['absent'] ?? 0 }}</td></tr>
            <tr><th>Late</th><td>{{ $payload['attendance']['late'] ?? 0 }}</td><th>Leave</th><td>{{ $payload['attendance']['leave'] ?? 0 }}</td></tr>
        </table>
        <h2>Subject performance</h2>
        <table>
            <tr><th>Subject</th><th>Average</th><th>Latest</th><th>Attempts</th></tr>
            @forelse (($payload['analysis']['subjects'] ?? []) as $subject => $row)
                <tr>
                    <td>{{ $subject }}</td>
                    <td>{{ $row['average'] ?? 0 }}%</td>
                    <td>{{ $row['latest'] ?? 0 }}%</td>
                    <td>{{ $row['attempts'] ?? 0 }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No subject marks are stored for this student yet.</td></tr>
            @endforelse
        </table>
        <h2>Recommendations</h2>
        <ul>
            @forelse (($payload['analysis']['recommendations'] ?? []) as $item)
                <li>{{ $item }}</li>
            @empty
                <li>No recommendations were generated.</li>
            @endforelse
        </ul>
    @elseif ($type === 'teacher')
        <h2>Teacher details</h2>
        <table>
            <tr><th>Teacher</th><td>{{ $payload['teacher'] ?? '—' }}</td></tr>
            <tr><th>Assigned classes</th><td>{{ empty($payload['classes']) ? 'None' : implode(', ', $payload['classes']) }}</td></tr>
            <tr><th>Staff attendance</th><td>{{ $payload['attendance']['present'] ?? 0 }} present, {{ $payload['attendance']['absent'] ?? 0 }} absent</td></tr>
            <tr><th>Class average</th><td>{{ isset($payload['class_average_percentage']) ? $payload['class_average_percentage'].'%' : 'Not available' }}</td></tr>
        </table>
    @elseif ($type === 'attendance')
        <h2>Attendance totals</h2>
        <table>
            <tr><th>Present</th><th>Absent</th><th>Late</th><th>Leave</th></tr>
            <tr>
                <td>{{ $payload['totals']['present'] ?? 0 }}</td>
                <td>{{ $payload['totals']['absent'] ?? 0 }}</td>
                <td>{{ $payload['totals']['late'] ?? 0 }}</td>
                <td>{{ $payload['totals']['leave'] ?? 0 }}</td>
            </tr>
        </table>
        <h2>Attendance by class</h2>
        <table>
            <tr><th>Class</th><th>Present</th><th>Absent</th><th>Records</th></tr>
            @forelse (($payload['by_class'] ?? []) as $class => $row)
                <tr>
                    <td>{{ $class }}</td>
                    <td>{{ $row['present'] ?? 0 }}</td>
                    <td>{{ $row['absent'] ?? 0 }}</td>
                    <td>{{ $row['total'] ?? 0 }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No attendance records were found for these filters.</td></tr>
            @endforelse
        </table>
    @else
        <h2>School figures</h2>
        <table>
            <tr><th>Active students</th><td>{{ $payload['students'] ?? 0 }}</td><th>Active teachers</th><td>{{ $payload['teachers'] ?? 0 }}</td></tr>
            <tr><th>Classes</th><td>{{ $payload['classes'] ?? 0 }}</td><th>Present attendance records</th><td>{{ $payload['attendance_present'] ?? 0 }}</td></tr>
            <tr><th>Fees collected</th><td>{{ number_format((float) ($payload['fee_collected'] ?? 0), 2) }}</td><th>Fees outstanding</th><td>{{ number_format((float) ($payload['fee_outstanding'] ?? 0), 2) }}</td></tr>
            <tr><th>Average exam percentage</th><td colspan="3">{{ $payload['average_exam_percentage'] ?? 0 }}%</td></tr>
        </table>
    @endif
</body>
</html>
