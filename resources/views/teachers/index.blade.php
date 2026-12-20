@extends('layouts.app')
@section('title', 'Teachers')
@section('content')
    <div class="mb-4 flex justify-between gap-3">
        <form method="GET"><input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search teachers"></form>
        @if (auth()->user()->hasPermission('teachers.manage'))
            <a class="erp-btn" href="{{ route('teachers.create') }}">Register teacher</a>
        @endif
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Specialization</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($teachers as $teacher)
                <tr>
                    <td>{{ $teacher->employee_id }}</td>
                    <td>{{ $teacher->fullName() }}</td>
                    <td>{{ $teacher->email }}</td>
                    <td>{{ $teacher->specialization ?: '—' }}</td>
                    <td>{{ ucfirst($teacher->status) }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('teachers.show', $teacher) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No teachers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $teachers->links() }}</div>
@endsection
