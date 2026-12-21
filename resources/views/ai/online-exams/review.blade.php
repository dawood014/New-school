@extends('layouts.app')
@section('title', 'Review attempt')
@section('content')
    <div class="erp-card mb-6 p-5">
        <p class="font-semibold">{{ $attempt->student?->fullName() }} · {{ $exam->title }}</p>
        <p class="text-sm text-slate-500">Preliminary result: {{ $attempt->result?->obtained_marks }} / {{ $attempt->result?->total_marks }} ({{ $attempt->result?->percentage }}%)</p>
    </div>

    @foreach ($attempt->answers as $answer)
        <div class="erp-card mb-4 p-5">
            <p class="text-xs uppercase text-slate-500">{{ $answer->question?->type }} · {{ $answer->question?->marks }} marks</p>
            <p class="mt-2 font-medium">{{ $answer->question?->question_text }}</p>
            <p class="mt-2 text-sm">Answer: {{ $answer->selected_option ?: $answer->answer_text ?: 'No answer' }}</p>
            @if ($answer->question?->isObjective())
                <p class="mt-2 text-sm">Auto marks: {{ $answer->auto_marks }} · {{ $answer->is_correct ? 'Correct' : 'Incorrect' }}</p>
            @else
                <p class="mt-2 text-sm text-slate-600">AI suggested marks: {{ $answer->ai_suggested_marks ?? 'Not available' }}. {{ $answer->evaluation?->explanation }}</p>
                <form method="POST" action="{{ route('online-exams.answers.mark', [$exam, $answer]) }}" class="mt-3 grid gap-3 md:grid-cols-3">
                    @csrf
                    <input class="erp-input" type="number" step="0.5" name="teacher_marks" value="{{ $answer->teacher_marks ?? $answer->ai_suggested_marks }}" required>
                    <input class="erp-input md:col-span-2" name="feedback" value="{{ $answer->feedback }}" placeholder="Teacher feedback">
                    <button class="erp-btn">Approve marks</button>
                </form>
            @endif
        </div>
    @endforeach
@endsection
