@extends('layouts.app')
@section('title', 'Teacher attendance')
@section('content')
    <form method="GET" class="mb-4"><input class="erp-input w-48" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></form>
    <form method="POST" action="{{ route('staff-attendance.store') }}" class="erp-card overflow-hidden">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">
        <table class="erp-table">
            <thead><tr><th>Teacher</th><th>Employee ID</th><th>Status</th><th>Check-in</th><th>Check-out</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse ($teachers as $teacher)
                @php $row = $existing->get($teacher->id); @endphp
                <tr>
                    <td>{{ $teacher->fullName() }}</td>
                    <td>{{ $teacher->employee_id }}</td>
                    <td>
                        <select class="erp-input" name="records[{{ $teacher->id }}][status]">
                            @foreach (['present','absent','late','leave'] as $status)
                                <option value="{{ $status }}" @selected(($row?->status ?? 'present') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input class="erp-input" type="time" name="records[{{ $teacher->id }}][check_in]" value="{{ $row?->check_in ? substr((string) $row->check_in, 0, 5) : '' }}"></td>
                    <td><input class="erp-input" type="time" name="records[{{ $teacher->id }}][check_out]" value="{{ $row?->check_out ? substr((string) $row->check_out, 0, 5) : '' }}"></td>
                    <td><input class="erp-input" name="records[{{ $teacher->id }}][remarks]" value="{{ $row?->remarks ?? '' }}"></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No active teachers found.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4"><button class="erp-btn">Save teacher attendance</button></div>
    </form>
@endsection
