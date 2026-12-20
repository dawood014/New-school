@extends('layouts.app')
@section('title', 'Student attendance')
@section('content')
    <form method="GET" class="erp-card mb-4 grid gap-3 p-4 md:grid-cols-5">
        <input class="erp-input" type="date" name="date" value="{{ $date }}">
        <select class="erp-input" name="class_id"><option value="">Class</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name }}</option>@endforeach</select>
        <select class="erp-input" name="section_id"><option value="">Section</option>@foreach ($sections as $section)<option value="{{ $section->id }}" @selected($sectionId == $section->id)>{{ $section->name }}</option>@endforeach</select>
        <input class="erp-input" type="month" name="month" value="{{ $month }}">
        <button class="erp-btn-secondary">Load</button>
    </form>

    <div class="mb-4 grid gap-3 md:grid-cols-4">
        @foreach (['present','absent','late','leave'] as $status)
            <div class="erp-card p-4"><p class="text-sm text-slate-500">{{ ucfirst($status) }} this month</p><p class="text-2xl font-semibold">{{ $summary[$status] ?? 0 }}</p></div>
        @endforeach
    </div>

    @if ($students->isNotEmpty() && auth()->user()->hasPermission('attendance.manage'))
        <form method="POST" action="{{ route('attendance.store') }}" class="erp-card overflow-hidden">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $date }}">
            <input type="hidden" name="school_class_id" value="{{ $classId }}">
            <input type="hidden" name="section_id" value="{{ $sectionId }}">
            <table class="erp-table">
                <thead><tr><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                @foreach ($students as $student)
                    @php $row = $existing[$student->id] ?? null; @endphp
                    <tr>
                        <td>{{ $student->fullName() }}</td>
                        <td>
                            <select class="erp-input" name="records[{{ $student->id }}][status]">
                                @foreach (['present','absent','late','leave'] as $status)
                                    <option value="{{ $status }}" @selected(($row->status ?? 'present') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input class="erp-input" name="records[{{ $student->id }}][remarks]" value="{{ $row->remarks ?? '' }}"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="p-4"><button class="erp-btn">Save attendance</button></div>
        </form>
    @elseif($classId)
        <p class="text-slate-500">No active students in this class section.</p>
    @endif
@endsection
