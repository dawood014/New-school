@extends('layouts.app')
@section('title', 'Monitor '.$exam->title)
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold">{{ $exam->title }}</h3>
            <p class="text-sm text-slate-500">{{ $exam->schoolClass?->name }} {{ $exam->section?->name }} · {{ $exam->subject?->name }} · {{ ucfirst($exam->status) }}</p>
        </div>
        <a class="erp-btn-secondary" href="{{ route('online-exams.show', $exam) }}">Back to examination</a>
    </div>

    <div class="mb-4 grid gap-3 md:grid-cols-5">
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Assigned</p><p class="mt-1 font-semibold">{{ $counts['assigned'] ?? 0 }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Not started</p><p class="mt-1 font-semibold">{{ $counts['not_started'] ?? 0 }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Attempting</p><p class="mt-1 font-semibold">{{ $counts['attempting'] ?? 0 }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Submitted</p><p class="mt-1 font-semibold">{{ $counts['submitted'] ?? 0 }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Time expired</p><p class="mt-1 font-semibold">{{ $counts['expired'] ?? 0 }}</p></div>
    </div>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Student</th><th>ID</th><th>Class</th><th>Section</th><th>Status</th><th>Start</th><th>Submitted</th><th>Remaining</th><th>Last activity</th><th>Connection</th><th>Alerts</th><th>Restriction</th>
                </tr>
            </thead>
            <tbody id="monitor-rows">
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['student'] }}</td>
                    <td>{{ $row['admission_no'] }}</td>
                    <td>{{ $row['class'] }}</td>
                    <td>{{ $row['section'] ?: '—' }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td>{{ $row['started_at'] ?: '—' }}</td>
                    <td>{{ $row['submitted_at'] ?? '—' }}</td>
                    <td>{{ $row['remaining'] !== null ? gmdate('i:s', $row['remaining']) : '—' }}</td>
                    <td>{{ $row['last_activity'] }}</td>
                    <td>{{ $row['connection'] }}</td>
                    <td>{{ $row['alerts'] }}</td>
                    <td>
                        @if ($row['attempt_id'] && $row['status'] === 'in_progress')
                            @if ($row['restricted'])
                                <form method="POST" action="{{ route('online-exams.release', [$exam, $row['attempt_id']]) }}">@csrf<button class="erp-btn-secondary">Release ({{ $row['restricted_seconds'] }}s)</button></form>
                            @else
                                <form method="POST" action="{{ route('online-exams.restrict', [$exam, $row['attempt_id']]) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <input type="hidden" name="duration_seconds" value="120">
                                    <input class="erp-input" name="reason" placeholder="Reason" required>
                                    <button class="erp-btn-secondary">Restrict 2 min</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('online-exams.extra-time', [$exam, $row['attempt_id']]) }}" class="mt-2 flex gap-2">
                                @csrf
                                <input class="erp-input w-20" type="number" name="minutes" value="5" min="1" max="60">
                                <button class="erp-btn-secondary">Add time</button>
                            </form>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Suspicious activity</div>
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Event</th><th>Time</th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->student?->fullName() }}</td>
                    <td>{{ $event->event_type }}</td>
                    <td>{{ $event->created_at?->format('d M Y H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center text-slate-500">No suspicious activity recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Restriction audit</div>
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Reason</th><th>Duration</th><th>Started</th><th>Release</th></tr></thead>
            <tbody>
            @forelse ($restrictions as $restriction)
                <tr>
                    <td>{{ $restriction->student?->fullName() }}</td>
                    <td>{{ $restriction->reason }}</td>
                    <td>{{ $restriction->duration_seconds }}s</td>
                    <td>{{ $restriction->starts_at?->format('d M Y H:i:s') }}</td>
                    <td>{{ $restriction->release_type ?: 'Active' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">No restrictions recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
    setInterval(async function () {
        const response = await fetch(@json(route('online-exams.monitor-feed', $exam)), { headers: { 'Accept': 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        data.rows.forEach(function (row, index) {
            const cells = document.querySelectorAll('#monitor-rows tr')[index]?.children;
            if (!cells) return;
            cells[4].textContent = row.status;
            cells[6].textContent = row.submitted_at || '—';
            cells[7].textContent = row.remaining !== null ? String(Math.floor(row.remaining / 60)).padStart(2, '0') + ':' + String(row.remaining % 60).padStart(2, '0') : '—';
            cells[8].textContent = row.last_activity;
            cells[9].textContent = row.connection;
            cells[10].textContent = row.alerts;
        });
    }, 5000);
</script>
@endpush
