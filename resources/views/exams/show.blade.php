@extends('layouts.app')
@section('title', $exam->name)
@section('content')
    @if (auth()->user()->hasPermission('exams.manage'))
        <form method="POST" action="{{ route('exams.subjects.store', $exam) }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-4">
            @csrf
            <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="exam_date">
            <input class="erp-input" type="number" name="total_marks" value="100">
            <input class="erp-input" type="number" name="passing_marks" value="40">
            <input class="erp-input" type="number" name="duration_minutes" value="120">
            <button class="erp-btn">Add subject paper</button>
        </form>
        <div class="mb-4 flex gap-2">
            <form method="POST" action="{{ route('exams.results.generate', $exam) }}">@csrf<button class="erp-btn">Generate results</button></form>
            <form method="POST" action="{{ route('exams.results.publish', $exam) }}">@csrf<button class="erp-btn-secondary">Publish results</button></form>
        </div>
    @endif

    <div class="erp-card mb-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Class</th><th>Subject</th><th>Date</th><th>Marks</th><th></th></tr></thead>
            <tbody>
            @foreach ($exam->subjects as $paper)
                <tr>
                    <td>{{ $paper->schoolClass?->name }}</td>
                    <td>{{ $paper->subject?->name }}</td>
                    <td>{{ optional($paper->exam_date)->format('d M Y') ?: '—' }}</td>
                    <td>{{ $paper->passing_marks }} / {{ $paper->total_marks }}</td>
                    <td>
                        @if (auth()->user()->hasPermission('exams.manage'))
                            <a class="text-blue-600" href="{{ route('exams.marks', [$exam, $paper]) }}">Enter marks</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Class</th><th>Obtained</th><th>%</th><th>Grade</th><th>Position</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($exam->results as $result)
                <tr>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->student?->schoolClass?->name }}</td>
                    <td>{{ $result->obtained_marks }} / {{ $result->total_marks }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade }}</td>
                    <td>{{ $result->position }}</td>
                    <td>{{ ucfirst($result->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">Results have not been generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
