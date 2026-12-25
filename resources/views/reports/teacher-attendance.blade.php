@extends('layouts.app')
@section('title', 'Teacher Attendance Report')
@section('content')
    <div class="mb-4 grid gap-4 md:grid-cols-5">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Total Teachers</p><p class="mt-2 text-2xl font-semibold">{{ $summary['teachers'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Present</p><p class="mt-2 text-2xl font-semibold">{{ $summary['present'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Absent</p><p class="mt-2 text-2xl font-semibold">{{ $summary['absent'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Late</p><p class="mt-2 text-2xl font-semibold">{{ $summary['late'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">On Leave</p><p class="mt-2 text-2xl font-semibold">{{ $summary['leave'] }}</p></div>
    </div>

    <form method="GET" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-4">
        <input class="erp-input" type="date" name="date" value="{{ $filters['date'] }}" placeholder="Date">
        <input class="erp-input" type="date" name="from" value="{{ $filters['from'] }}" placeholder="From">
        <input class="erp-input" type="date" name="to" value="{{ $filters['to'] }}" placeholder="To">
        <select class="erp-input" name="teacher_id">
            <option value="">All teachers</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected((string) $filters['teacher_id'] === (string) $teacher->id)>{{ $teacher->fullName() }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="department_id">
            <option value="">All departments</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) $filters['department_id'] === (string) $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="status">
            <option value="">All statuses</option>
            @foreach (['present', 'absent', 'late', 'leave'] as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <input class="erp-input" name="search" value="{{ $filters['search'] }}" placeholder="Search teacher, employee ID, remarks">
        <div class="flex flex-wrap gap-2 md:col-span-4">
            <button class="erp-btn">Filter report</button>
            <a class="erp-btn-secondary" href="{{ route('reports.teacher-attendance.export', request()->query()) }}">Export Excel / CSV</a>
            <a class="erp-btn-secondary" href="{{ route('reports.teacher-attendance.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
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
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->teacher?->fullName() ?? '—' }}</td>
                    <td>{{ $row->teacher?->employee_id ?? '—' }}</td>
                    <td>{{ $row->teacher?->hrEmployee?->department?->name ?? '—' }}</td>
                    <td>{{ optional($row->attendance_date)->format('d M Y') }}</td>
                    <td>{{ ucfirst($row->status) }}</td>
                    <td>{{ $row->check_in ? substr((string) $row->check_in, 0, 5) : '—' }}</td>
                    <td>{{ $row->check_out ? substr((string) $row->check_out, 0, 5) : '—' }}</td>
                    <td>{{ $row->remarks ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-slate-500">No saved teacher attendance records match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
