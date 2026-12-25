@extends('layouts.app')
@section('title', 'Student Analytics')
@section('content')
    @if (auth()->user()->hasRole('parent') && $students->count() > 1)
        <form method="GET" class="erp-card mb-6 flex flex-wrap items-end gap-3 p-5">
            <div class="min-w-64 flex-1">
                <label class="mb-1 block text-sm text-slate-500">Child</label>
                <select class="erp-input" name="student_id">
                    @foreach ($students as $item)
                        <option value="{{ $item->id }}" @selected($student?->id === $item->id)>{{ $item->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="erp-btn">Analyze</button>
        </form>
    @elseif (! auth()->user()->hasRole(['student', 'parent']))
        <form method="GET" class="erp-card mb-6 flex flex-wrap items-end gap-3 p-5">
            <div class="min-w-64 flex-1">
                <label class="mb-1 block text-sm text-slate-500">Student</label>
                <select class="erp-input" name="student_id">
                    @foreach ($students as $item)
                        <option value="{{ $item->id }}" @selected($student?->id === $item->id)>{{ $item->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="erp-btn">Analyze</button>
        </form>
    @endif

    @if ($analysis)
        <div class="grid gap-4 md:grid-cols-4">
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Student</p><p class="mt-2 text-xl font-semibold">{{ $analysis['student'] }}</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Trend</p><p class="mt-2 text-xl font-semibold">{{ str_replace('_', ' ', $analysis['trend']) }}</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Weak subjects</p><p class="mt-2 text-xl font-semibold">{{ $analysis['weak_subjects']->count() }}</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Needs support</p><p class="mt-2 text-xl font-semibold">{{ $analysis['needs_support'] ? 'Yes' : 'No' }}</p></div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <div class="erp-card p-5">
                <h3 class="font-semibold">Subject comparison</h3>
                <canvas id="subjectChart" class="mt-4" height="180"></canvas>
            </div>
            <div class="erp-card p-5">
                <h3 class="font-semibold">Examination progress</h3>
                <canvas id="progressChart" class="mt-4" height="180"></canvas>
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-4">
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Attendance</p><p class="mt-2 text-xl font-semibold">{{ $analysis['attendance']['percentage'] ?? 0 }}%</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Present</p><p class="mt-2 text-xl font-semibold">{{ $analysis['attendance']['present'] ?? 0 }}</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Absent</p><p class="mt-2 text-xl font-semibold">{{ $analysis['attendance']['absent'] ?? 0 }}</p></div>
            <div class="erp-card p-5"><p class="text-sm text-slate-500">Late / Leave</p><p class="mt-2 text-xl font-semibold">{{ ($analysis['attendance']['late'] ?? 0) + ($analysis['attendance']['leave'] ?? 0) }}</p></div>
        </div>

        <div class="erp-card mt-6 overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Examination results</div>
            <table class="erp-table">
                <thead><tr><th>Examination</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($analysis['results'] as $result)
                    <tr>
                        <td>{{ $result['exam'] ?: '—' }}</td>
                        <td>{{ $result['percentage'] }}</td>
                        <td>{{ $result['grade'] ?: '—' }}</td>
                        <td>{{ ucfirst($result['status'] ?? 'recorded') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-slate-500">No examination results for this student.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="erp-card mt-6 overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Subject-wise marks</div>
            <table class="erp-table">
                <thead><tr><th>Subject</th><th>Average %</th><th>Latest %</th><th>Attempts</th></tr></thead>
                <tbody>
                @forelse ($analysis['subjects'] as $name => $row)
                    <tr>
                        <td>{{ $name }}</td>
                        <td>{{ $row['average'] }}</td>
                        <td>{{ $row['latest'] }}</td>
                        <td>{{ $row['attempts'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-slate-500">No stored examination marks for this student.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <div class="erp-card p-5">
                <h3 class="font-semibold">Strengths</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700">
                    @forelse ($analysis['strong_subjects'] as $subject)
                        <li>{{ $subject }}</li>
                    @empty
                        <li>No strong subject has been identified from the stored marks.</li>
                    @endforelse
                </ul>
            </div>
            <div class="erp-card p-5">
                <h3 class="font-semibold">Weaknesses</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700">
                    @forelse ($analysis['weak_subjects'] as $subject)
                        <li>{{ $subject }}</li>
                    @empty
                        <li>No weak subject has been identified from the stored marks.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="erp-card mt-6 overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Recent attendance</div>
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                @forelse (($analysis['attendance']['recent'] ?? []) as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ ucfirst($row['status']) }}</td>
                        <td>{{ $row['remarks'] ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-slate-500">No attendance records for this student.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="erp-card mt-6 p-5">
            <h3 class="font-semibold">Recommendations</h3>
            <p class="mt-1 text-xs text-slate-500">Source: {{ str_contains($analysis['source'] ?? '', 'openai') ? 'School records with assistant notes' : 'School records' }}. Figures come from stored marks.</p>
            @if (! empty($analysis['summary']))
                <p class="mt-3 text-sm text-slate-700">{{ $analysis['summary'] }}</p>
            @endif
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700">
                @foreach ($analysis['recommendations'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="erp-card p-8 text-center text-slate-500">No student is available for analysis.</div>
    @endif

    @if ($support->isNotEmpty())
        <div class="erp-card mt-6 overflow-hidden">
            <div class="border-b px-4 py-3 font-semibold">Students who need academic support</div>
            <table class="erp-table">
                <thead><tr><th>Student</th><th>Class</th><th>Latest %</th></tr></thead>
                <tbody>
                @foreach ($support as $row)
                    <tr>
                        <td>{{ $row['student']->fullName() }}</td>
                        <td>{{ $row['student']->schoolClass?->name }}</td>
                        <td>{{ $row['percentage'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const subjects = @json($analysis['subjects'] ?? []);
        const results = @json($analysis['results'] ?? []);
        if (document.getElementById('subjectChart')) {
            new Chart(document.getElementById('subjectChart'), {
                type: 'bar',
                data: {
                    labels: Object.keys(subjects),
                    datasets: [{ label: 'Average %', data: Object.values(subjects).map(row => row.average), backgroundColor: '#2563eb' }]
                },
                options: { scales: { y: { beginAtZero: true, max: 100 } } }
            });
            new Chart(document.getElementById('progressChart'), {
                type: 'line',
                data: {
                    labels: results.map(row => row.exam),
                    datasets: [{ label: 'Percentage', data: results.map(row => row.percentage), borderColor: '#0f766e', tension: 0.3 }]
                },
                options: { scales: { y: { beginAtZero: true, max: 100 } } }
            });
        }
    </script>
@endpush
