@extends('layouts.app')
@section('title', 'Examination activity logs')
@section('content')
    <div class="erp-card overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Audit log</div>
        <table class="erp-table">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d M Y H:i') }}</td>
                    <td>{{ $log->user?->name }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->description }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No examination audit records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Student monitoring events</div>
        <table class="erp-table">
            <thead><tr><th>Time</th><th>Student</th><th>Examination</th><th>Event</th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->created_at?->format('d M Y H:i:s') }}</td>
                    <td>{{ $event->student?->fullName() }}</td>
                    <td>{{ $event->exam?->title }}</td>
                    <td>{{ $event->event_type }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No monitoring events yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
