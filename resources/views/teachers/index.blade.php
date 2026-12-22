@extends('layouts.app')
@section('title', 'Teachers')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search teachers">
            <button class="erp-btn-secondary" type="submit">Search</button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <x-import-toolbar module="teachers" staff />
            @if (auth()->user()->hasPermission('teachers.manage'))
                <a class="erp-btn" href="{{ route('teachers.create') }}">Register teacher</a>
            @endif
        </div>
    </div>
    <x-bulk-bar module="teachers" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'teachers.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'teachers.manage'],
        ['value' => 'export', 'label' => 'Bulk export', 'permission' => 'teachers.view'],
        ['value' => 'print', 'label' => 'Bulk print', 'permission' => 'teachers.view'],
        ['value' => 'delete', 'label' => 'Bulk archive', 'permission' => 'teachers.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>ID</th><th>Name</th><th>Email</th><th>Specialization</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($teachers as $teacher)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $teacher->id }}"></td>
                    <td>{{ $teacher->employee_id }}</td>
                    <td>{{ $teacher->fullName() }}</td>
                    <td>{{ $teacher->email }}</td>
                    <td>{{ $teacher->specialization ?: '—' }}</td>
                    <td>{{ ucfirst($teacher->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('teachers.show', $teacher), 'icon' => '👁'],
                            ['label' => 'Edit', 'url' => route('teachers.edit', $teacher), 'icon' => '✎', 'permission' => 'teachers.manage'],
                            ['label' => 'Print', 'url' => route('teachers.print', $teacher), 'icon' => '🖨', 'target' => '_blank'],
                            ['label' => 'Change Status', 'url' => route('teachers.status', $teacher), 'method' => 'POST', 'icon' => '🔁', 'permission' => 'teachers.manage', 'confirm' => 'Change this teacher\'s status?'],
                            ['label' => 'Delete', 'url' => route('teachers.destroy', $teacher), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'teachers.manage', 'danger' => true, 'confirm' => 'Archive this teacher record?'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No teachers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $teachers->links() }}</div>
@endsection
