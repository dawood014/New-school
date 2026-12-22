@extends('layouts.app')
@section('title', 'Student attendance')
@section('content')
    <div class="mb-4 flex justify-end"><x-import-toolbar module="attendance" /></div>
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

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Recent attendance records</div>
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Student</th><th>Status</th><th>Remarks</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($recent as $record)
                <tr>
                    <td>{{ optional($record->attendance_date)->format('d M Y') }}</td>
                    <td>{{ $record->student?->fullName() }}</td>
                    <td>{{ ucfirst($record->status) }}</td>
                    <td>{{ $record->remarks ?: '—' }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Student', 'url' => $record->student ? route('students.show', $record->student).'#attendance' : route('attendance.index'), 'icon' => '👁', 'permission' => 'students.view', 'show' => (bool) $record->student],
                            ['label' => 'Open Class Register', 'url' => route('attendance.index', ['date' => optional($record->attendance_date)->toDateString(), 'class_id' => $record->school_class_id, 'section_id' => $record->section_id]), 'icon' => '📅'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No attendance records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
