@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="erp-card p-5">
        <h3 class="text-lg font-semibold">{{ $exam->title }}</h3>
        <p class="mt-2 text-sm text-slate-600">{{ $exam->subject?->name }} · {{ $exam->duration_minutes }} minutes · {{ $exam->total_marks }} marks</p>
        <p class="mt-2 text-sm">Window: {{ $exam->exam_date->format('d M Y') }} {{ substr($exam->start_time, 0, 5) }} to {{ substr($exam->end_time, 0, 5) }}</p>
        <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">{{ $exam->instructions ?: 'Read each question carefully. Answers save automatically. The server enforces the examination timer.' }}</div>

        @if ($result)
            <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
                Published result: {{ $result->obtained_marks }} / {{ $result->total_marks }} ({{ $result->percentage }}%).
            </div>
        @elseif ($attempt?->status === 'submitted')
            <p class="mt-4 text-sm text-slate-600">Your examination was submitted. Results appear here after publication.</p>
        @elseif ($exam->isOpenNow())
            <form method="POST" action="{{ route('my-exams.start', $exam) }}" class="mt-4">
                @csrf
                <button class="erp-btn">{{ $attempt ? 'Continue examination' : 'Start examination' }}</button>
            </form>
        @else
            <p class="mt-4 text-sm text-amber-700">This examination is not open right now.</p>
        @endif
    </div>
@endsection
