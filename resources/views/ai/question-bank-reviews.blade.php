@extends('layouts.app')
@section('title', 'Question Bank Review')
@section('content')
    <form method="POST" action="{{ route('question-bank.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <h3 class="font-semibold md:col-span-3">Create MCQ</h3>
        <select class="erp-input" name="school_class_id" required>@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
        <select class="erp-input" name="subject_id" required>@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
        <select class="erp-input" name="difficulty"><option>easy</option><option selected>medium</option><option>hard</option></select>
        <input class="erp-input" name="chapter" placeholder="Chapter">
        <input class="erp-input" name="topic" placeholder="Topic">
        <input class="erp-input" type="number" step="0.5" name="marks" value="1">
        <input class="erp-input" type="number" step="0.25" name="negative_marks" value="0" placeholder="Negative marks">
        <textarea class="erp-input md:col-span-3" name="question_text" required placeholder="Question"></textarea>
        <input class="erp-input" name="option_a" placeholder="Option A" required>
        <input class="erp-input" name="option_b" placeholder="Option B" required>
        <input class="erp-input" name="option_c" placeholder="Option C" required>
        <input class="erp-input" name="option_d" placeholder="Option D" required>
        <select class="erp-input" name="correct_option" required><option value="">Correct answer</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
        <button class="erp-btn md:col-span-3">Save approved MCQ</button>
    </form>

    <form method="GET" class="erp-card mb-6 flex flex-wrap gap-3 p-5">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search questions">
        <select class="erp-input" name="status">
            <option value="">All statuses</option>
            @foreach (['submitted', 'draft', 'approved', 'rejected'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select class="erp-input" name="school_class_id">
            <option value="">All classes</option>
            @foreach ($classes as $class)<option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>{{ $class->name }}</option>@endforeach
        </select>
        <select class="erp-input" name="subject_id">
            <option value="">All subjects</option>
            @foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>{{ $subject->name }}</option>@endforeach
        </select>
        <select class="erp-input" name="difficulty">
            <option value="">All difficulties</option>
            @foreach (['easy', 'medium', 'hard'] as $difficulty)<option value="{{ $difficulty }}" @selected(request('difficulty') === $difficulty)>{{ ucfirst($difficulty) }}</option>@endforeach
        </select>
        <select class="erp-input" name="created_by">
            <option value="">All teachers</option>
            @foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(request('created_by') == $teacher->id)>{{ $teacher->name }}</option>@endforeach
        </select>
        <button class="erp-btn">Filter</button>
    </form>

    <form method="POST" action="{{ route('question-bank.bulk') }}" class="mb-4">
        @csrf
        <div class="mb-3 flex flex-wrap gap-2">
            <button class="erp-btn" name="action" value="approve">Approve selected</button>
            <input class="erp-input" name="remarks" placeholder="Rejection reason for bulk reject">
            <button class="erp-btn-secondary" name="action" value="reject">Reject selected</button>
        </div>
        <div class="space-y-4">
            @forelse ($questions as $question)
                <div class="erp-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="question_ids[]" value="{{ $question->id }}"> Select</label>
                            <p class="text-xs uppercase text-slate-500">{{ $question->type }} · {{ $question->schoolClass?->name }} · {{ $question->subject?->name }} · {{ $question->difficulty }} · {{ ucfirst($question->status) }}</p>
                            <p class="mt-2 font-medium">{{ $question->question_text }}</p>
                            <p class="mt-1 text-sm text-slate-500">Marks: {{ $question->marks }} · Topic: {{ $question->topic ?: '—' }} · Submitted by {{ $question->creator?->name ?? 'System' }}</p>
                        </div>
                    </div>
                    @if ($question->options->isNotEmpty())
                        <ul class="mt-3 space-y-1 text-sm text-slate-700">
                            @foreach ($question->options as $option)
                                <li>{{ $option->label }}. {{ $option->option_text }} @if ($option->is_correct) <span class="font-semibold text-emerald-700">(correct)</span> @endif</li>
                            @endforeach
                        </ul>
                    @elseif ($question->type === 'mcq')
                        <p class="mt-3 text-sm text-red-600">This MCQ has no stored options.</p>
                    @endif
                    @if ($question->review_remarks)
                        <p class="mt-2 text-sm text-slate-600">Latest remarks: {{ $question->review_remarks }}</p>
                    @endif
                    @if ($question->status !== 'approved')
                        <div class="mt-4 flex flex-wrap gap-3">
                            <button class="erp-btn" form="approve-{{ $question->id }}">Approve</button>
                            <input class="erp-input" form="reject-{{ $question->id }}" name="remarks" placeholder="Reason for rejection" required>
                            <button class="erp-btn-secondary" form="reject-{{ $question->id }}">Reject</button>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('question-bank.update', $question) }}" class="mt-4 grid gap-2 md:grid-cols-4">
                        @csrf @method('PUT')
                        <input class="erp-input md:col-span-2" name="question_text" value="{{ $question->question_text }}">
                        <input class="erp-input" type="number" step="0.5" name="marks" value="{{ $question->marks }}">
                        <select class="erp-input" name="difficulty"><option @selected($question->difficulty==='easy')>easy</option><option @selected($question->difficulty==='medium')>medium</option><option @selected($question->difficulty==='hard')>hard</option></select>
                        <input class="erp-input" name="chapter" value="{{ $question->chapter }}" placeholder="Chapter">
                        <input class="erp-input" name="topic" value="{{ $question->topic }}" placeholder="Topic">
                        <button class="erp-btn-secondary">Save edit</button>
                    </form>
                    <form method="POST" action="{{ route('question-bank.destroy', $question) }}" class="mt-2" onsubmit="return confirm('Delete this question from the bank?')">
                        @csrf @method('DELETE')
                        <button class="erp-btn-secondary">Delete</button>
                    </form>
                </div>
            @empty
                <div class="erp-card p-8 text-center text-slate-500">No question banks match these filters.</div>
            @endforelse
        </div>
    </form>
    @foreach ($questions as $question)
        <form id="approve-{{ $question->id }}" method="POST" action="{{ route('question-bank.approve', $question) }}" class="hidden">@csrf</form>
        <form id="reject-{{ $question->id }}" method="POST" action="{{ route('question-bank.reject', $question) }}" class="hidden">@csrf</form>
    @endforeach
    <div class="mt-4">{{ $questions->links() }}</div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Approval history</div>
        <table class="erp-table">
            <thead><tr><th>Question</th><th>Submitted</th><th>Reviewer</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse ($history as $review)
                <tr>
                    <td>{{ \Illuminate\Support\Str::limit($review->question?->question_text, 60) }}</td>
                    <td>{{ optional($review->submitted_at)->format('d M Y H:i') ?: '—' }}</td>
                    <td>{{ $review->reviewer?->name ?? '—' }}</td>
                    <td>{{ ucfirst($review->status) }}</td>
                    <td>{{ $review->remarks ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">No approval history yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
