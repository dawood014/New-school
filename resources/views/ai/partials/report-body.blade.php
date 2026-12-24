@php
    $payload = $report->payload ?? [];
    $type = $report->type;
    $summary = $report->summary;
    if (is_string($summary) && str_contains($summary, 'OpenAI is not configured')) {
        $summary = 'This report is calculated from stored school records.';
    }
    $summary = \App\Support\PublicCopy::clean($summary);
@endphp

<div class="erp-card p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-400">{{ ucfirst($type) }} report</p>
            <h3 class="mt-1 text-lg font-semibold">{{ $report->title }}</h3>
            <p class="mt-1 text-sm text-slate-500">Generated {{ $report->created_at?->format('d M Y H:i') }} from live school records.</p>
        </div>
    </div>
    <p class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $summary }}</p>
</div>

@if ($type === 'student')
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Student</p><p class="mt-2 font-semibold">{{ $payload['student'] ?? '—' }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Class</p><p class="mt-2 font-semibold">{{ $payload['class'] ?? '—' }} {{ $payload['section'] ?? '' }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Present</p><p class="mt-2 font-semibold">{{ $payload['attendance']['present'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Absent</p><p class="mt-2 font-semibold">{{ $payload['attendance']['absent'] ?? 0 }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Subject performance</div>
        <table class="erp-table">
            <thead><tr><th>Subject</th><th>Average</th><th>Latest</th><th>Attempts</th></tr></thead>
            <tbody>
            @forelse (($payload['analysis']['subjects'] ?? []) as $subject => $row)
                <tr>
                    <td>{{ $subject }}</td>
                    <td>{{ $row['average'] ?? 0 }}%</td>
                    <td>{{ $row['latest'] ?? 0 }}%</td>
                    <td>{{ $row['attempts'] ?? 0 }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No subject marks are stored for this student yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="erp-card p-5">
            <h3 class="font-semibold">Weak subjects</h3>
            <p class="mt-2 text-sm text-slate-600">{{ empty($payload['analysis']['weak_subjects']) ? 'None identified' : implode(', ', $payload['analysis']['weak_subjects']) }}</p>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Strong subjects</h3>
            <p class="mt-2 text-sm text-slate-600">{{ empty($payload['analysis']['strong_subjects']) ? 'None identified' : implode(', ', $payload['analysis']['strong_subjects']) }}</p>
        </div>
    </div>
    <div class="erp-card mt-6 p-5">
        <h3 class="font-semibold">Recommendations</h3>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
            @forelse (($payload['analysis']['recommendations'] ?? []) as $item)
                <li>{{ $item }}</li>
            @empty
                <li>No recommendations were generated.</li>
            @endforelse
        </ul>
    </div>
@elseif ($type === 'teacher')
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Teacher</p><p class="mt-2 font-semibold">{{ $payload['teacher'] ?? '—' }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Staff attendance</p><p class="mt-2 font-semibold">{{ $payload['attendance']['present'] ?? 0 }} present · {{ $payload['attendance']['absent'] ?? 0 }} absent</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Class average</p><p class="mt-2 font-semibold">{{ isset($payload['class_average_percentage']) ? $payload['class_average_percentage'].'%' : 'Not available' }}</p></div>
    </div>
    <div class="erp-card mt-6 p-5">
        <h3 class="font-semibold">Assigned classes</h3>
        <p class="mt-2 text-sm text-slate-600">{{ empty($payload['classes']) ? 'No class sections assigned.' : implode(', ', $payload['classes']) }}</p>
    </div>
@elseif ($type === 'fee')
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Invoiced</p><p class="mt-2 font-semibold">{{ number_format((float) ($payload['totals']['invoiced'] ?? 0), 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Collected</p><p class="mt-2 font-semibold">{{ number_format((float) ($payload['totals']['paid'] ?? 0), 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Outstanding</p><p class="mt-2 font-semibold">{{ number_format((float) ($payload['totals']['outstanding'] ?? 0), 2) }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Class</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse (($payload['invoices'] ?? []) as $invoice)
                <tr>
                    <td>{{ $invoice['invoice_no'] ?? '—' }}</td>
                    <td>{{ $invoice['student'] ?? '—' }}</td>
                    <td>{{ $invoice['class'] ?? '—' }}</td>
                    <td>{{ number_format((float) ($invoice['paid'] ?? 0), 2) }}</td>
                    <td>{{ number_format((float) ($invoice['balance'] ?? 0), 2) }}</td>
                    <td>{{ ucfirst($invoice['status'] ?? '') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-slate-500">No fee records matched these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@elseif ($type === 'attendance')
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Present</p><p class="mt-2 font-semibold">{{ $payload['totals']['present'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Absent</p><p class="mt-2 font-semibold">{{ $payload['totals']['absent'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Late</p><p class="mt-2 font-semibold">{{ $payload['totals']['late'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Leave</p><p class="mt-2 font-semibold">{{ $payload['totals']['leave'] ?? 0 }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Attendance by class</div>
        <table class="erp-table">
            <thead><tr><th>Class</th><th>Present</th><th>Absent</th><th>Records</th></tr></thead>
            <tbody>
            @forelse (($payload['by_class'] ?? []) as $class => $row)
                <tr>
                    <td>{{ $class }}</td>
                    <td>{{ $row['present'] ?? 0 }}</td>
                    <td>{{ $row['absent'] ?? 0 }}</td>
                    <td>{{ $row['total'] ?? 0 }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No attendance records were found for these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@else
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Active students</p><p class="mt-2 text-2xl font-semibold">{{ $payload['students'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Active teachers</p><p class="mt-2 text-2xl font-semibold">{{ $payload['teachers'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Classes</p><p class="mt-2 text-2xl font-semibold">{{ $payload['classes'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Present attendance records</p><p class="mt-2 text-2xl font-semibold">{{ $payload['attendance_present'] ?? 0 }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fees collected</p><p class="mt-2 text-2xl font-semibold">{{ number_format((float) ($payload['fee_collected'] ?? 0), 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fees outstanding</p><p class="mt-2 text-2xl font-semibold">{{ number_format((float) ($payload['fee_outstanding'] ?? 0), 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Average exam percentage</p><p class="mt-2 text-2xl font-semibold">{{ $payload['average_exam_percentage'] ?? 0 }}%</p></div>
    </div>
@endif
