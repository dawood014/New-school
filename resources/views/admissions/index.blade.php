@extends('layouts.app')
@section('title', 'Admissions')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search applications">
            <select class="erp-input w-44" name="status">
                <option value="">All statuses</option>
                @foreach (['submitted','under_review','documents_verified','approved','rejected','enrolled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                @endforeach
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <div class="flex gap-2">
            <a class="erp-btn-secondary" href="{{ route('admissions.report') }}">Admission report</a>
            @if (auth()->user()->hasPermission('admissions.manage'))
                <a class="erp-btn" href="{{ route('admissions.create') }}">Manual registration</a>
            @endif
        </div>
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Application</th><th>Applicant</th><th>Class</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($applications as $application)
                <tr>
                    <td>{{ $application->application_no }}</td>
                    <td>{{ $application->fullName() }}</td>
                    <td>{{ $application->schoolClass?->name }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($application->status)) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('admissions.show', $application), 'icon' => '👁'],
                            ['label' => 'Start Review', 'url' => route('admissions.review', $application), 'method' => 'POST', 'icon' => '📝', 'permission' => 'admissions.manage', 'show' => $application->status === 'submitted'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No admission applications found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
