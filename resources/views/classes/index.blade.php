@extends('layouts.app')
@section('title', 'Classes & Sections')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <form method="GET" class="flex flex-wrap gap-2">
                <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search classes">
                <button class="erp-btn-secondary" type="submit">Search</button>
            </form>
            <a class="erp-btn-secondary" href="{{ route('sections.index') }}">Manage sections</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-import-toolbar module="classes" />
            <a class="erp-btn" href="{{ route('classes.create') }}">Create class</a>
        </div>
    </div>
    <x-bulk-bar module="classes" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'classes.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'classes.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>Class</th><th>Students</th><th>Sections</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($classes as $class)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $class->id }}"></td>
                    <td>{{ $class->name }}</td>
                    <td>{{ $class->students_count }}</td>
                    <td>{{ $class->classSections->pluck('section.name')->filter()->join(', ') ?: 'None' }}</td>
                    <td>{{ ucfirst($class->status ?? 'active') }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('classes.show', $class), 'icon' => '👁'],
                            ['label' => 'Edit', 'url' => route('classes.edit', $class), 'icon' => '✎', 'permission' => 'classes.manage'],
                            ['label' => 'Change Status', 'url' => route('classes.status', $class), 'method' => 'POST', 'icon' => '🔁', 'permission' => 'classes.manage', 'confirm' => 'Change this class status?'],
                            ['label' => 'Delete', 'url' => route('classes.destroy', $class), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'classes.manage', 'danger' => true, 'confirm' => 'Delete this class?'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No classes created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
