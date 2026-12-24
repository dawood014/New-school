@extends('layouts.app')
@section('title', 'Discipline report')
@section('content')
    <div class="grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Incidents</p><p class="text-2xl font-semibold">{{ $incidents }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Rewards</p><p class="text-2xl font-semibold">{{ $rewards }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Parents notified</p><p class="text-2xl font-semibold">{{ $notified }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Student</th><th>Category</th><th>Incident</th></tr></thead>
            <tbody>
            @forelse ($rows as $incident)
                <tr><td>{{ $incident->incident_date->format('d M Y') }}</td><td>{{ $incident->student?->fullName() }}</td><td>{{ $incident->category?->name ?: '—' }}</td><td>{{ $incident->title }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No incidents recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Reward records</div>
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Student</th><th>Title</th></tr></thead>
            <tbody>
            @forelse (($rewardRows ?? []) as $reward)
                <tr><td>{{ $reward->awarded_on->format('d M Y') }}</td><td>{{ $reward->student?->fullName() }}</td><td>{{ $reward->title }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-8 text-center text-slate-500">No rewards recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
