@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="erp-card p-5">
        <h3 class="text-lg font-semibold">{{ $exam->title }}</h3>
        <p class="mt-2 text-sm text-slate-600">{{ $exam->subject?->name }} · {{ $exam->duration_minutes }} minutes · {{ $exam->questions()->count() }} questions · {{ $exam->total_marks }} marks</p>
        <p class="mt-2 text-sm">Window: {{ $exam->exam_date->format('d M Y') }} {{ substr($exam->start_time, 0, 5) }} to {{ substr($exam->end_time, 0, 5) }}</p>
        <dl class="mt-4 grid gap-2 text-sm md:grid-cols-2">
            <div><dt class="text-slate-500">Passing marks</dt><dd>{{ $exam->passing_marks }}</dd></div>
            <div><dt class="text-slate-500">Allowed attempts</dt><dd>{{ $exam->allowed_attempts ?: 1 }}</dd></div>
            <div><dt class="text-slate-500">Negative marking</dt><dd>{{ $exam->negative_marking ? 'Yes, '.$exam->negative_marks.' marks' : 'No' }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd>{{ ucfirst($exam->status) }}</dd></div>
        </dl>
        <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            <p class="font-semibold">Instructions</p>
            <p class="mt-2">{{ $exam->instructions ?: 'Read each question carefully. Answers save automatically. The server enforces the examination timer.' }}</p>
        </div>

        @if ($result)
            <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
                Published result: {{ $result->obtained_marks }} / {{ $result->total_marks }} ({{ $result->percentage }}%) · Grade {{ $result->grade() }} · {{ $result->passed() ? 'Pass' : 'Fail' }}.
                <a class="ml-2 underline" href="{{ route('my-exams.results.pdf', $result) }}">Download PDF</a>
            </div>
        @elseif ($attempt?->status === 'in_progress' && ($exam->isOpenNow() || $exam->isPaused()))
            <form method="POST" action="{{ route('my-exams.start', $exam) }}" class="mt-4">
                @csrf
                <button class="erp-btn">{{ $exam->isPaused() ? 'Examination paused' : 'Continue examination' }}</button>
            </form>
        @elseif ($exam->status === 'announced')
            <p class="mt-4 text-sm text-amber-700">This examination has been announced. Questions will be available after it is started.</p>
        @elseif ($exam->isOpenNow() && ($attemptsUsed ?? 0) < max(1, (int) ($exam->allowed_attempts ?: 1)))
            @if ($attempt?->status === 'submitted')
                <p class="mt-4 text-sm text-slate-600">Your previous attempt was submitted. Results appear here after publication.</p>
            @endif
            <form method="POST" action="{{ route('my-exams.start', $exam) }}" class="mt-4 space-y-3">
                @csrf
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="instructions_accepted" value="1" required>
                    I have read the examination instructions and I am ready to start.
                </label>
                <button class="erp-btn">Start examination</button>
            </form>
        @elseif ($attempt?->status === 'submitted')
            <p class="mt-4 text-sm text-slate-600">Your examination was submitted. Results appear here after publication.</p>
        @else
            <p class="mt-4 text-sm text-amber-700">This examination is not open right now.</p>
        @endif
    </div>
@endsection
