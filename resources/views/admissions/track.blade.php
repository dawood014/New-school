@extends('layouts.public')
@section('title', 'Track admission')
@section('content')
    <div class="erp-card p-6">
        <h1 class="text-2xl font-semibold">Track admission application</h1>
        <form method="GET" action="{{ route('admissions.track') }}" class="mt-4 flex flex-wrap gap-2">
            <input class="erp-input w-64" name="application_no" value="{{ request('application_no') }}" placeholder="APP-2026-0001" required>
            <button class="erp-btn" type="submit">Track</button>
        </form>
        @if (request()->filled('application_no') && ! $application)
            <p class="mt-4 text-sm text-red-600">No application was found for that tracking number.</p>
        @endif
        @if ($application)
            <dl class="mt-6 grid gap-3 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Applicant</dt><dd>{{ $application->fullName() }}</dd></div>
                <div><dt class="text-slate-500">Status</dt><dd>{{ str_replace('_', ' ', ucfirst($application->status)) }}</dd></div>
                <div><dt class="text-slate-500">Class</dt><dd>{{ $application->schoolClass?->name }}</dd></div>
                <div><dt class="text-slate-500">Session</dt><dd>{{ $application->academicSession?->name }}</dd></div>
            </dl>
            <h2 class="mt-6 font-semibold">History</h2>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($application->histories as $history)
                    <li>{{ $history->created_at->format('d M Y H:i') }} · {{ $history->notes }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
