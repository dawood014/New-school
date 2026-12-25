@extends('layouts.app')
@section('title', $exam->title)
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-950 px-4 py-3 text-white">
        <div>
            <p>{{ $exam->title }}</p>
            <p class="text-xs text-slate-300">{{ $exam->subject?->name }} · {{ $exam->schoolClass?->name }} · {{ $exam->total_marks }} marks · {{ $questions->count() }} questions</p>
        </div>
        <div class="text-right">
            <p>Question <span id="current-question-label">1</span> of {{ $questions->count() }}</p>
            <p>Time remaining: <span id="timer">--:--</span></p>
        </div>
    </div>
    <div id="pause-banner" class="mb-4 {{ $paused ? '' : 'hidden' }} rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
        This examination is paused. Saved answers are kept. You can review questions, but answering stays locked until it is resumed.
    </div>
    <div id="exam-warning" class="mb-4 hidden rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900"></div>
    <div id="restriction-banner" class="mb-4 {{ $restrictedSeconds ? '' : 'hidden' }} rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
        Examination access is temporarily restricted. Saved answers are kept. Time remaining on restriction: <span id="restriction-timer">{{ $restrictedSeconds }}</span> seconds.
    </div>
    <p class="mb-4 text-sm text-slate-500">Answers save automatically. The server timer is authoritative. Browser focus events are warning signals only and do not fail the examination.</p>
    <div class="mb-3 flex flex-wrap gap-2 text-xs">
        <span class="rounded-lg bg-emerald-50 px-2 py-1">Answered</span>
        <span class="rounded-lg bg-white px-2 py-1 ring-1 ring-slate-200">Unanswered</span>
        <span class="rounded-lg bg-amber-50 px-2 py-1">Skipped</span>
        <span class="rounded-lg bg-sky-50 px-2 py-1">Marked for review</span>
    </div>

    <form id="exam-form" method="POST" action="{{ route('my-exams.submit', $exam) }}">
        @csrf
        @foreach ($questions as $index => $question)
            @php
                $answer = $answers[$question->id] ?? null;
                $flagged = (bool) (($attempt->review_flags[(string) $question->id] ?? false));
                $skipped = (bool) (($attempt->skipped_flags[(string) $question->id] ?? false));
            @endphp
            <div class="erp-card mb-4 p-5 question-card {{ $index === 0 ? '' : 'hidden' }}" data-question="{{ $question->id }}" data-index="{{ $index }}" data-skipped="{{ $skipped ? '1' : '0' }}">
                <p class="text-xs uppercase text-slate-500">Question {{ $index + 1 }} of {{ $questions->count() }} · {{ $question->marks }} marks</p>
                <p class="mt-2 font-medium">{{ $question->question_text }}</p>
                @if (in_array($question->type, ['mcq', 'true_false']))
                    <div class="mt-3 space-y-2">
                        @foreach ($question->options as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="q{{ $question->id }}" value="{{ $option->label }}" @checked($answer?->selected_option === $option->label) data-save @disabled($paused)>
                                {{ $option->label }}. {{ $option->option_text }}
                            </label>
                        @endforeach
                    </div>
                @else
                    <textarea class="erp-input mt-3 min-h-24" data-save data-text @disabled($paused)>{{ $answer?->answer_text }}</textarea>
                @endif
                <label class="mt-4 flex items-center gap-2 text-sm">
                    <input type="checkbox" data-review @checked($flagged) @disabled($paused)> Mark for review
                </label>
            </div>
        @endforeach
        <div class="mb-4 flex flex-wrap gap-2" id="question-nav">
            @foreach ($questions as $index => $question)
                @php
                    $answer = $answers[$question->id] ?? null;
                    $answered = (bool) ($answer?->selected_option || $answer?->answer_text);
                    $flagged = (bool) (($attempt->review_flags[(string) $question->id] ?? false));
                    $skipped = (bool) (($attempt->skipped_flags[(string) $question->id] ?? false));
                    $navClass = $flagged ? 'bg-sky-50' : ($answered ? 'bg-emerald-50' : ($skipped ? 'bg-amber-50' : 'bg-white'));
                @endphp
                <button type="button" class="rounded-lg border px-3 py-1 text-sm question-jump {{ $navClass }}" data-index="{{ $index }}">{{ $index + 1 }}</button>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2">
            <button class="erp-btn-secondary" type="button" id="prev-question">Previous</button>
            <button class="erp-btn-secondary" type="button" id="next-question">Next</button>
            <button class="erp-btn-secondary" type="button" id="skip-question">Skip</button>
            <button class="erp-btn" type="button" id="finish-exam">Finish examination</button>
            <button class="hidden" type="submit" id="submit-exam">Submit examination</button>
        </div>
    </form>

    <div id="finish-dialog" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4">
        <div class="erp-card w-full max-w-lg p-5">
            <h3 class="text-lg font-semibold">Finish examination?</h3>
            <p class="mt-2 text-sm text-slate-600">Review your progress before submitting. You can return to unanswered questions.</p>
            <dl class="mt-4 grid gap-2 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Total questions</dt><dd id="finish-total">{{ $questions->count() }}</dd></div>
                <div><dt class="text-slate-500">Answered</dt><dd id="finish-answered">0</dd></div>
                <div><dt class="text-slate-500">Unanswered</dt><dd id="finish-unanswered">0</dd></div>
                <div><dt class="text-slate-500">Marked for review</dt><dd id="finish-review">0</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <button class="erp-btn-secondary" type="button" id="finish-review-btn">Return and review</button>
                <button class="erp-btn" type="button" id="finish-confirm">Submit examination</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let remainingStart = {{ (int) $remaining }};
    let started = Date.now();
    let restrictedSeconds = {{ (int) $restrictedSeconds }};
    let paused = {{ $paused ? 'true' : 'false' }};
    let current = 0;
    let submitting = false;
    const timer = document.getElementById('timer');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const cards = [...document.querySelectorAll('.question-card')];
    const warning = document.getElementById('exam-warning');
    const finishDialog = document.getElementById('finish-dialog');

    function cardState(card) {
        const selected = card.querySelector('input[type=radio]:checked');
        const text = card.querySelector('[data-text]');
        const review = card.querySelector('[data-review]');
        const answered = Boolean((selected && selected.value) || (text && text.value.trim()));
        return {
            answered,
            skipped: card.dataset.skipped === '1' && !answered,
            review: Boolean(review && review.checked)
        };
    }

    function paintNav(card) {
        const jump = document.querySelector('.question-jump[data-index="' + card.dataset.index + '"]');
        if (!jump) return;
        const state = cardState(card);
        jump.classList.remove('bg-emerald-50', 'bg-amber-50', 'bg-sky-50', 'bg-white');
        jump.classList.add(state.review ? 'bg-sky-50' : (state.answered ? 'bg-emerald-50' : (state.skipped ? 'bg-amber-50' : 'bg-white')));
    }

    function showQuestion(index) {
        current = Math.max(0, Math.min(cards.length - 1, index));
        cards.forEach((card, i) => card.classList.toggle('hidden', i !== current));
        document.getElementById('current-question-label').textContent = String(current + 1);
    }

    function tick() {
        const left = paused ? remainingStart : Math.max(0, remainingStart - Math.floor((Date.now() - started) / 1000));
        const m = String(Math.floor(left / 60)).padStart(2, '0');
        const s = String(left % 60).padStart(2, '0');
        timer.textContent = m + ':' + s;
        if (restrictedSeconds > 0) {
            restrictedSeconds -= 1;
            document.getElementById('restriction-timer').textContent = Math.max(0, restrictedSeconds);
            document.getElementById('restriction-banner').classList.toggle('hidden', restrictedSeconds <= 0);
        }
        if (!paused && left <= 0 && !submitting) {
            submitting = true;
            document.getElementById('exam-form').submit();
        }
    }
    tick();
    setInterval(tick, 1000);

    async function saveCard(card, extra) {
        if (restrictedSeconds > 0 || paused) return;
        const questionId = card.dataset.question;
        const selected = card.querySelector('input[type=radio]:checked');
        const text = card.querySelector('[data-text]');
        const review = card.querySelector('[data-review]');
        const payload = Object.assign({
            question_id: questionId,
            selected_option: selected ? selected.value : null,
            answer_text: text ? text.value : null,
            marked_for_review: review ? review.checked : false,
            skipped: card.dataset.skipped === '1'
        }, extra || {});
        if (payload.selected_option || payload.answer_text) {
            card.dataset.skipped = '0';
            payload.skipped = false;
        }
        localStorage.setItem('exam-{{ $exam->id }}-' + questionId, JSON.stringify(payload));
        try {
            const response = await fetch(@json(route('my-exams.answers.save', $exam)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (response.status === 423) {
                const data = await response.json();
                if (data.paused) setPaused(true);
            }
            if (response.ok) paintNav(card);
        } catch (error) {
            warning.textContent = 'Connection lost. Your latest answers are kept on this device and will save when the connection returns.';
            warning.classList.remove('hidden');
        }
    }

    function restoreLocalAnswers() {
        cards.forEach(card => {
            const saved = localStorage.getItem('exam-{{ $exam->id }}-' + card.dataset.question);
            if (!saved) return;
            try {
                const payload = JSON.parse(saved);
                if (payload.selected_option && !card.querySelector('input[type=radio]:checked')) {
                    const input = card.querySelector('input[type=radio][value="' + payload.selected_option + '"]');
                    if (input) input.checked = true;
                }
                const text = card.querySelector('[data-text]');
                if (text && payload.answer_text && !text.value) text.value = payload.answer_text;
                const review = card.querySelector('[data-review]');
                if (review && payload.marked_for_review) review.checked = true;
                if (payload.skipped) card.dataset.skipped = '1';
                paintNav(card);
            } catch (error) {}
        });
    }

    function setPaused(state) {
        paused = state;
        document.getElementById('pause-banner').classList.toggle('hidden', !paused);
        document.querySelectorAll('[data-save], [data-review], [data-text]').forEach(input => input.disabled = paused);
        if (paused) {
            remainingStart = remainingStart;
            started = Date.now();
        }
    }

    async function recordEvent(type) {
        try {
            const response = await fetch(@json(route('my-exams.events', $exam)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ event_type: type })
            });
            const data = await response.json();
            if (data.warning) {
                warning.textContent = data.warning;
                warning.classList.remove('hidden');
            }
        } catch (error) {}
    }

    async function heartbeat() {
        try {
            const response = await fetch(@json(route('my-exams.heartbeat', $exam)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({})
            });
            const data = await response.json();
            if (data.submitted) {
                window.location = @json(route('my-exams.show', $exam));
                return;
            }
            if (typeof data.paused === 'boolean') setPaused(data.paused);
            if (typeof data.remaining === 'number') {
                remainingStart = data.remaining;
                started = Date.now();
            }
            restrictedSeconds = data.restricted_seconds || 0;
            document.getElementById('restriction-banner').classList.toggle('hidden', restrictedSeconds <= 0);
        } catch (error) {
            recordEvent('offline');
        }
    }

    function openFinishDialog() {
        let answered = 0, unanswered = 0, review = 0;
        cards.forEach(card => {
            const state = cardState(card);
            if (state.answered) answered += 1; else unanswered += 1;
            if (state.review) review += 1;
        });
        document.getElementById('finish-answered').textContent = String(answered);
        document.getElementById('finish-unanswered').textContent = String(unanswered);
        document.getElementById('finish-review').textContent = String(review);
        finishDialog.classList.remove('hidden');
        finishDialog.classList.add('flex');
    }

    document.querySelectorAll('.question-card').forEach(card => {
        card.querySelectorAll('[data-save], [data-review]').forEach(input => {
            input.addEventListener('change', () => saveCard(card));
            input.addEventListener('blur', () => saveCard(card));
        });
        paintNav(card);
    });
    document.getElementById('prev-question').addEventListener('click', () => showQuestion(current - 1));
    document.getElementById('next-question').addEventListener('click', () => showQuestion(current + 1));
    document.getElementById('skip-question').addEventListener('click', () => {
        const card = cards[current];
        const state = cardState(card);
        if (!state.answered) {
            card.dataset.skipped = '1';
            saveCard(card, { skipped: true });
            paintNav(card);
        }
        showQuestion(current + 1);
    });
    document.getElementById('finish-exam').addEventListener('click', () => {
        if (paused) return;
        openFinishDialog();
    });
    document.getElementById('finish-review-btn').addEventListener('click', () => {
        finishDialog.classList.add('hidden');
        finishDialog.classList.remove('flex');
    });
    document.getElementById('finish-confirm').addEventListener('click', async () => {
        if (submitting || paused) return;
        submitting = true;
        for (const card of cards) await saveCard(card);
        document.getElementById('exam-form').submit();
    });
    document.querySelectorAll('.question-jump').forEach(button => button.addEventListener('click', () => showQuestion(Number(button.dataset.index))));
    document.addEventListener('visibilitychange', () => { if (document.hidden) recordEvent('tab_hidden'); });
    window.addEventListener('blur', () => recordEvent('window_blur'));
    window.addEventListener('offline', () => recordEvent('offline'));
    window.addEventListener('online', () => {
        recordEvent('online');
        cards.forEach(saveCard);
    });
    restoreLocalAnswers();
    setInterval(() => cards.forEach(saveCard), 15000);
    setInterval(heartbeat, 5000);
</script>
@endpush
