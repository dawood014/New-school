@extends('layouts.app')
@section('title', auth()->user()->hasRole('teacher') ? 'Quizzes' : 'Online Examinations')
@section('content')
    @unless (auth()->user()->hasRole('teacher'))
        <div class="mb-4 flex justify-end"><x-import-toolbar module="questions" /></div>
        <div class="mb-4 flex flex-wrap gap-2">
            <a class="erp-btn-secondary" href="{{ route('question-bank.reviews') }}">Review question banks</a>
            <a class="erp-btn-secondary" href="{{ route('online-exams.activity') }}">Examination activity logs</a>
        </div>
    @endunless
    <form method="POST" action="{{ route('online-exams.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <input class="erp-input md:col-span-3" name="title" placeholder="Examination title" required>
        <select class="erp-input" name="academic_session_id">
            @foreach ($sessions as $academicSession)
                <option value="{{ $academicSession->id }}" @selected(($session?->id) == $academicSession->id)>{{ $academicSession->name }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
        <select class="erp-input" name="section_id"><option value="">All sections</option>@foreach ($sections as $section)<option value="{{ $section->id }}">{{ $section->name }}</option>@endforeach</select>
        <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
        <input class="erp-input" name="chapters" placeholder="Chapters">
        <input class="erp-input" name="topics" placeholder="Topics">
        <select class="erp-input" name="type">
            <option value="quiz">Quiz</option>
            @unless (auth()->user()->hasRole('teacher'))
                <option value="midterm">Midterm</option>
                <option value="final">Final</option>
                <option value="practice">Practice</option>
            @endunless
        </select>
        <input class="erp-input" type="date" name="exam_date" value="{{ now()->toDateString() }}" required>
        <input class="erp-input" type="time" name="start_time" value="00:00" required>
        <input class="erp-input" type="time" name="end_time" value="23:59" required>
        <input class="erp-input" type="number" name="duration_minutes" value="30" min="5">
        <input class="erp-input" type="number" name="passing_marks" value="10">
        <input class="erp-input" type="number" name="allowed_attempts" value="1" min="1" max="5" placeholder="Allowed attempts">
        <input class="erp-input" type="number" name="question_count" min="1" placeholder="Question count">
        <input class="erp-input" type="number" step="0.25" name="negative_marks" value="0" placeholder="Negative marks">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="negative_marking" value="1"> Negative marking</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="randomize_questions" value="1"> Randomize questions</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="randomize_options" value="1"> Randomize options</label>
        <textarea class="erp-input md:col-span-3" name="description" placeholder="Examination description"></textarea>
        <textarea class="erp-input md:col-span-3" name="instructions" placeholder="Instructions for students"></textarea>
        <button class="erp-btn md:col-span-3">{{ auth()->user()->hasRole('teacher') ? 'Create draft quiz' : 'Create draft examination' }}</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Window</th><th>Questions</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($exams as $exam)
                <tr>
                    <td>{{ $exam->title }}</td>
                    <td>{{ $exam->schoolClass?->name }} {{ $exam->section?->name }}</td>
                    <td>{{ $exam->subject?->name }}</td>
                    <td>{{ $exam->exam_date->format('d M Y') }} {{ substr($exam->start_time, 0, 5) }}-{{ substr($exam->end_time, 0, 5) }}</td>
                    <td>{{ $exam->questions_count }}</td>
                    <td>{{ ucfirst($exam->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('online-exams.show', $exam), 'icon' => '👁'],
                            ['label' => 'Monitor', 'url' => route('online-exams.monitor', $exam), 'icon' => '📡'],
                            ['label' => 'Reports', 'url' => route('online-exams.reports', $exam), 'icon' => '📊'],
                            ['label' => 'Download', 'url' => route('online-exams.pdf', $exam), 'icon' => '⬇'],
                            ['label' => 'Print', 'url' => route('online-exams.pdf', $exam), 'icon' => '🖨', 'target' => '_blank'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No online examinations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
