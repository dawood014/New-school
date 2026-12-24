@extends('layouts.app')
@section('title', 'Parent-teacher communication')
@section('content')
    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search discussions">
        <button class="erp-btn-secondary" type="submit">Filter</button>
    </form>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('communication.threads.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Start discussion</h3>
            <select class="erp-input" name="student_id" required>
                <option value="">Student</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}">{{ $student->fullName() }}{{ $student->parentGuardian?->user_id ? '' : ' · no parent login' }}</option>
                @endforeach
            </select>
            <p class="text-xs text-slate-500">Students without a linked parent login can still have a discussion. The parent cannot reply until a parent account is linked.</p>
            <select class="erp-input" name="teacher_user_id"><option value="">Teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select>
            <input class="erp-input" name="subject" placeholder="Subject" required>
            <textarea class="erp-input" name="body" rows="3" required></textarea>
            <button class="erp-btn" type="submit">Send</button>
        </form>
        <form method="POST" action="{{ route('communication.meetings.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Meeting request</h3>
            <select class="erp-input" name="student_id" required><option value="">Student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
            <select class="erp-input" name="teacher_user_id"><option value="">Teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select>
            <input class="erp-input" type="datetime-local" name="scheduled_at" required>
            <input class="erp-input" name="purpose" placeholder="Purpose" required>
            <button class="erp-btn" type="submit">Request meeting</button>
        </form>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Subject</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($threads as $thread)
                <tr>
                    <td>{{ $thread->student?->fullName() }}</td>
                    <td>{{ $thread->subject }}</td>
                    <td>{{ ucfirst($thread->status) }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('communication.show', $thread) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No discussions yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $threads->links() }}</div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>When</th><th>Purpose</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($meetings as $meeting)
                <tr>
                    <td>{{ $meeting->student?->fullName() }}</td>
                    <td>{{ $meeting->scheduled_at->format('d M Y H:i') }}</td>
                    <td>{{ $meeting->purpose }}</td>
                    <td>{{ ucfirst($meeting->status) }}</td>
                    <td class="text-right">
                        @if ($meeting->status === 'pending')
                            <form method="POST" action="{{ route('communication.meetings.review', $meeting) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="erp-btn-secondary">Approve</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No meeting requests.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
