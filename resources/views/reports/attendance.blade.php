@extends('layouts.app')
@section('title', 'Attendance report')
@section('content')
    <form method="GET" class="mb-4"><input class="erp-input w-48" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></form>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Present</th><th>Absent</th><th>Late</th><th>Leave</th><th>Total</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->student?->fullName() }}</td>
                    <td>{{ $row->present_count }}</td>
                    <td>{{ $row->absent_count }}</td>
                    <td>{{ $row->late_count }}</td>
                    <td>{{ $row->leave_count }}</td>
                    <td>{{ $row->total }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Student', 'url' => $row->student ? route('students.show', $row->student).'#attendance' : route('reports.attendance'), 'icon' => '👁', 'permission' => 'students.view', 'show' => (bool) $row->student],
                            ['label' => 'View Attendance', 'url' => route('attendance.index'), 'icon' => '📅', 'permission' => 'attendance.view'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No attendance records for this month.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
