@extends('layouts.app')
@section('title', 'Notices')
@section('content')
    @if (auth()->user()->hasPermission('notices.manage'))
        <form method="POST" action="{{ route('notices.store') }}" class="erp-card mb-6 space-y-3 p-5">
            @csrf
            <input class="erp-input" name="title" placeholder="Title" required>
            <textarea class="erp-input" name="body" rows="4" required></textarea>
            <div class="grid gap-3 md:grid-cols-3">
                <select class="erp-input" name="audience">
                    <option value="all">Everyone</option>
                    <option value="teachers">Teachers</option>
                    <option value="students">Students</option>
                    <option value="parents">Parents</option>
                    <option value="staff">Staff</option>
                </select>
                <input class="erp-input" type="datetime-local" name="expires_at">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" checked> Publish now</label>
            </div>
            <button class="erp-btn">Save notice</button>
        </form>
    @endif
    <div class="space-y-3">
        @forelse ($notices as $notice)
            <div class="erp-card p-5">
                <div class="flex justify-between gap-3">
                    <div>
                        <h3 class="font-semibold">{{ $notice->title }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $notice->body }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ ucfirst($notice->audience) }} · {{ $notice->is_published ? 'Published' : 'Draft' }}</p>
                    </div>
                    @if (auth()->user()->hasPermission('notices.manage'))
                        <form method="POST" action="{{ route('notices.destroy', $notice) }}">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-slate-500">No notices available.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notices->links() }}</div>
@endsection
