@extends('layouts.app')
@section('title', 'Subjects')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search subjects">
            <button class="erp-btn-secondary" type="submit">Search</button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <x-import-toolbar module="subjects" />
            <a class="erp-btn" href="{{ route('subjects.create') }}">Add subject</a>
        </div>
    </div>
    <x-bulk-bar module="subjects" :actions="[
        ['value' => 'delete', 'label' => 'Bulk delete', 'permission' => 'subjects.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>Code</th><th>Name</th><th>Type</th><th>Classes</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $subject->id }}"></td>
                    <td>{{ $subject->code }}</td>
                    <td>{{ $subject->name }}</td>
                    <td>{{ ucfirst($subject->type) }}</td>
                    <td>{{ $subject->schoolClasses->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('subjects.show', $subject), 'icon' => '👁'],
                            ['label' => 'Edit', 'url' => route('subjects.edit', $subject), 'icon' => '✎', 'permission' => 'subjects.manage'],
                            ['label' => 'Delete', 'url' => route('subjects.destroy', $subject), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'subjects.manage', 'danger' => true, 'confirm' => 'Delete this subject?'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No subjects found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $subjects->links() }}</div>
@endsection
