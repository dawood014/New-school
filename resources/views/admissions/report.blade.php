@extends('layouts.app')
@section('title', 'Admission report')
@section('content')
    <div class="mb-4 grid gap-4 md:grid-cols-3">
        @forelse ($rows as $status => $total)
            <div class="erp-card p-5">
                <p class="text-sm text-slate-500">{{ str_replace('_', ' ', ucfirst($status)) }}</p>
                <p class="mt-2 text-3xl font-semibold">{{ $total }}</p>
            </div>
        @empty
            <div class="erp-card p-5 text-sm text-slate-500">No admission applications yet.</div>
        @endforelse
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Application</th><th>Applicant</th><th>Class</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($applications as $application)
                <tr>
                    <td><a class="text-blue-600" href="{{ route('admissions.show', $application) }}">{{ $application->application_no }}</a></td>
                    <td>{{ $application->fullName() }}</td>
                    <td>{{ $application->schoolClass?->name }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($application->status)) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No records to report.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
