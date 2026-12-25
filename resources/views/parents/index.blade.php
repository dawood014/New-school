@extends('layouts.app')
@section('title', 'Parents')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search parents">
            <select class="erp-input w-36" name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <button class="erp-btn-secondary">Filter</button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <x-import-toolbar module="parents" />
            @if (auth()->user()->hasPermission('parents.manage'))
                <a class="erp-btn" href="{{ route('parents.create') }}">Register parent</a>
            @endif
        </div>
    </div>
    <x-bulk-bar module="parents" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'parents.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'parents.manage'],
        ['value' => 'export', 'label' => 'Bulk export', 'permission' => 'parents.view'],
        ['value' => 'print', 'label' => 'Bulk print', 'permission' => 'parents.view'],
        ['value' => 'notify', 'label' => 'Bulk notification', 'permission' => 'notices.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>Name</th><th>Phone</th><th>Relation</th><th>Children</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($parents as $parent)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $parent->id }}"></td>
                    <td>{{ $parent->fullName() }}</td>
                    <td>{{ $parent->phone }}</td>
                    <td>{{ ucfirst($parent->relation) }}</td>
                    <td>{{ $parent->students_count }}</td>
                    <td>{{ ucfirst($parent->status ?? 'active') }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('parents.show', $parent), 'icon' => '👁'],
                            ['label' => 'Edit', 'url' => route('parents.edit', $parent), 'icon' => '✎', 'permission' => 'parents.manage'],
                            ['label' => 'View Linked Students', 'url' => route('parents.show', $parent).'#students', 'icon' => '👨‍👩‍👧'],
                            ['label' => 'View Contact Information', 'url' => route('parents.show', $parent).'#contact', 'icon' => '☎'],
                            ['label' => 'View Related Information', 'url' => route('parents.show', $parent).'#related', 'icon' => 'ℹ'],
                            ['label' => 'Print', 'url' => route('parents.print', $parent), 'icon' => '🖨', 'target' => '_blank'],
                            ['label' => 'Archive', 'url' => route('parents.archive', $parent), 'method' => 'POST', 'icon' => '📦', 'permission' => 'parents.manage', 'danger' => true, 'confirm' => 'Archive this parent? Linked student records will be preserved.', 'prompt' => 'Enter the archive reason', 'prompt_name' => 'notes'],
                            ['label' => 'Delete', 'url' => route('parents.destroy', $parent), 'method' => 'DELETE', 'icon' => '🗑', 'show' => auth()->user()->hasRole(['super_admin', 'school_admin']), 'danger' => true, 'confirm' => 'Delete '.$parent->fullName().'? '.$parent->students_count.' linked student record(s) will be kept and unlinked. The parent login will be disabled.'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No parents found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $parents->links() }}</div>
@endsection
