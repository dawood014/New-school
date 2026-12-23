@extends('layouts.app')
@section('title', $thread->subject)
@section('content')
    <div class="erp-card p-5">
        <p class="text-sm text-slate-500">{{ $thread->student?->fullName() }}</p>
        <div class="mt-4 space-y-3">
            @foreach ($thread->messages as $message)
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-slate-500">{{ $message->user?->name }} · {{ $message->created_at->format('d M Y H:i') }}</p>
                    <p class="mt-1">{{ $message->body }}</p>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('communication.reply', $thread) }}" class="mt-4 space-y-3">
            @csrf
            <textarea class="erp-input" name="body" rows="3" required></textarea>
            <button class="erp-btn" type="submit">Reply</button>
        </form>
    </div>
@endsection
