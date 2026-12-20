@extends('layouts.app')

@section('title', 'Dashboard')
@section('eyebrow', $session?->name ?? 'Academic session')

@section('content')
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Students</p><p class="mt-2 text-3xl font-semibold">{{ $stats['students'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Teachers</p><p class="mt-2 text-3xl font-semibold">{{ $stats['teachers'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Classes</p><p class="mt-2 text-3xl font-semibold">{{ $stats['classes'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Sections</p><p class="mt-2 text-3xl font-semibold">{{ $stats['sections'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Present today</p><p class="mt-2 text-3xl font-semibold">{{ $stats['attendance_present'] }} / {{ $stats['attendance_marked'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fees collected</p><p class="mt-2 text-3xl font-semibold">{{ number_format($stats['fee_collected'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fees pending</p><p class="mt-2 text-3xl font-semibold">{{ number_format($stats['fee_pending'], 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Exam results</p><p class="mt-2 text-3xl font-semibold">{{ $stats['results'] }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="erp-card p-5">
            <h3 class="font-semibold">Recent activity</h3>
            <div class="mt-4 space-y-3">
                @forelse ($activities as $activity)
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-sm font-medium">{{ $activity->description }}</p>
                        <p class="text-xs text-slate-500">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No activity recorded yet.</p>
                @endforelse
            </div>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Notices</h3>
            <div class="mt-4 space-y-3">
                @forelse ($notices as $notice)
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-sm font-medium">{{ $notice->title }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($notice->body, 140) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No published notices.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
