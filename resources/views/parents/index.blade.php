@extends('layouts.app')
@section('title', 'Parents')
@section('content')
    <div class="mb-4 flex justify-between">
        <form method="GET"><input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search parents"></form>
        @if (auth()->user()->hasPermission('parents.manage'))
            <a class="erp-btn" href="{{ route('parents.create') }}">Register parent</a>
        @endif
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Phone</th><th>Relation</th><th>Children</th><th></th></tr></thead>
            <tbody>
            @forelse ($parents as $parent)
                <tr>
                    <td>{{ $parent->fullName() }}</td>
                    <td>{{ $parent->phone }}</td>
                    <td>{{ ucfirst($parent->relation) }}</td>
                    <td>{{ $parent->students_count }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('parents.show', $parent) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No parents found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $parents->links() }}</div>
@endsection
