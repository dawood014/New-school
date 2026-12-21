@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="mb-4 flex items-center justify-between rounded-xl bg-slate-950 px-4 py-3 text-white">
        <p>{{ $exam->title }}</p>
        <p>Time remaining: <span id="timer">--:--</span></p>
    </div>
    <p class="mb-4 text-sm text-slate-500">Answers save automatically. The server timer is authoritative. Reasonable monitoring is used; this does not claim perfect prevention of cheating.</p>

    <form id="exam-form" method="POST" action="{{ route('my-exams.submit', $exam) }}">
        @csrf
        @foreach ($exam->questions as $index => $question)
            @php $answer = $answers[$question->id] ?? null; @endphp
            <div class="erp-card mb-4 p-5 question-card" data-question="{{ $question->id }}">
                <p class="text-xs uppercase text-slate-500">Question {{ $index + 1 }} · {{ $question->marks }} marks</p>
                <p class="mt-2 font-medium">{{ $question->question_text }}</p>
                @if (in_array($question->type, ['mcq', 'true_false']))
                    <div class="mt-3 space-y-2">
                        @foreach ($question->options as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="q{{ $question->id }}" value="{{ $option->label }}" @checked($answer?->selected_option === $option->label) data-save>
                                {{ $option->label }}. {{ $option->option_text }}
                            </label>
                        @endforeach
                    </div>
                @else
                    <textarea class="erp-input mt-3 min-h-24" data-save data-text>{{ $answer?->answer_text }}</textarea>
                @endif
            </div>
        @endforeach
        <button class="erp-btn" type="submit">Submit examination</button>
    </form>
@endsection

@push('scripts')
<script>
    const remainingStart = {{ (int) $remaining }};
    const started = Date.now();
    const timer = document.getElementById('timer');
    const token = document.querySelector('meta[name="csrf-token"]').content;

    function tick() {
        const left = Math.max(0, remainingStart - Math.floor((Date.now() - started) / 1000));
        const m = String(Math.floor(left / 60)).padStart(2, '0');
        const s = String(left % 60).padStart(2, '0');
        timer.textContent = m + ':' + s;
        if (left <= 0) {
            document.getElementById('exam-form').submit();
        }
    }
    tick();
    setInterval(tick, 1000);

    async function saveCard(card) {
        const questionId = card.dataset.question;
        const selected = card.querySelector('input[type=radio]:checked');
        const text = card.querySelector('[data-text]');
        await fetch(@json(route('my-exams.answers.save', $exam)), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            body: JSON.stringify({
                question_id: questionId,
                selected_option: selected ? selected.value : null,
                answer_text: text ? text.value : null
            })
        });
    }

    document.querySelectorAll('.question-card').forEach(card => {
        card.querySelectorAll('[data-save]').forEach(input => {
            input.addEventListener('change', () => saveCard(card));
            input.addEventListener('blur', () => saveCard(card));
        });
    });
    setInterval(() => document.querySelectorAll('.question-card').forEach(saveCard), 15000);
</script>
@endpush
