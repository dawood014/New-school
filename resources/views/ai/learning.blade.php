@extends('layouts.app')
@section('title', 'Learning Help')
@section('content')
    <div class="erp-card p-5">
        <p class="mb-4 text-sm text-slate-500">This assistant helps with homework, revision, and how to use the student portal. It does not change marks or examination answers.</p>
        <div class="mb-4 max-h-96 space-y-3 overflow-y-auto rounded-xl bg-slate-50 p-4">
            @forelse ($conversation?->messages ?? [] as $message)
                <div class="rounded-xl px-4 py-3 {{ $message->role === 'user' ? 'ml-8 bg-blue-600 text-white' : 'mr-8 bg-white' }}">
                    <p class="whitespace-pre-line text-sm">{{ \App\Support\PublicCopy::clean($message->content) }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Ask a study question or how to submit homework.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('ai.learning.store') }}" class="space-y-3">
            @csrf
            <textarea class="erp-input min-h-24" name="question" required></textarea>
            <button class="erp-btn">Ask</button>
        </form>
    </div>
@endsection
