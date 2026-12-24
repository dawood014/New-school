@extends('layouts.app')
@section('title', 'Report Generation')
@section('content')
    <form method="POST" action="{{ route('ai.reports.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <select class="erp-input" name="type" required>
            <option value="student">Student progress report</option>
            <option value="teacher">Teacher performance report</option>
            <option value="attendance">Attendance report</option>
            <option value="management">Management report</option>
            <option value="fee">Fee report</option>
        </select>
        <select class="erp-input" name="student_id">
            <option value="">Student</option>
            @foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach
        </select>
        <select class="erp-input" name="teacher_id">
            <option value="">Teacher</option>
            @foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->fullName() }}</option>@endforeach
        </select>
        <select class="erp-input" name="class_id">
            <option value="">Class</option>
            @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
        </select>
        <input class="erp-input" type="date" name="from">
        <input class="erp-input" type="date" name="to">
        <button class="erp-btn md:col-span-3">Generate report from live records</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>Type</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($reports as $report)
                <tr>
                    <td>{{ $report->title }}</td>
                    <td>{{ ucfirst($report->type) }}</td>
                    <td>{{ $report->created_at->format('d M Y H:i') }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('ai.reports.show', $report), 'icon' => '👁'],
                            ['label' => 'Download', 'url' => route('ai.reports.pdf', $report), 'icon' => '⬇'],
                            ['label' => 'Print', 'url' => route('ai.reports.show', $report), 'icon' => '🖨', 'target' => '_blank'],
                            ['label' => 'Delete', 'url' => route('ai.reports.destroy', $report), 'method' => 'DELETE', 'icon' => '🗑', 'danger' => true, 'confirm' => 'Delete this generated report?'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No generated reports yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
