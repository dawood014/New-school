@extends('layouts.app')
@section('title', 'Question Bank Review')
@section('content')
    <form method="GET" class="erp-card mb-6 flex flex-wrap gap-3 p-5">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search questions">
        <select class="erp-input" name="status">
            <option value="">Submitted, draft, and rejected</option>
            @foreach (['submitted', 'draft', 'approved', 'rejected'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="erp-btn">Filter</button>
    </form>

    <div class="space-y-4">
        @forelse ($questions as $question)
            <div class="erp-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase text-slate-500">{{ $question->type }} · {{ $question->schoolClass?->name }} · {{ $question->subject?->name }} · {{ ucfirst($question->status) }}</p>
                        <p class="mt-2 font-medium">{{ $question->question_text }}</p>
                        <p class="mt-1 text-sm text-slate-500">Marks: {{ $question->marks }} · Submitted by {{ $question->creator?->name ?? 'System' }}</p>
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
                        <form method="POST" action="{{ route('question-bank.approve', $question) }}">
                            @csrf
                            <button class="erp-btn">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('question-bank.reject', $question) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <input class="erp-input" name="remarks" placeholder="Reason for rejection" required>
                            <button class="erp-btn-secondary">Reject</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="erp-card p-8 text-center text-slate-500">No question banks are waiting for review.</div>
        @endforelse
    </div>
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
