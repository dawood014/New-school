@extends('layouts.app')
@section('title', 'Users and roles')
@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search users">
        <button class="erp-btn-secondary" type="submit">Search</button>
    </form>
    <form method="POST" action="{{ route('users.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <label class="text-sm font-medium">Full name <span class="text-red-600">*</span>
            <input class="erp-input mt-1" name="name" placeholder="Full name" required>
        </label>
        <label class="text-sm font-medium">Email <span class="text-red-600">*</span>
            <input class="erp-input mt-1" type="email" name="email" placeholder="Email" required>
        </label>
        <label class="text-sm font-medium">Phone
            <input class="erp-input mt-1" name="phone" placeholder="Phone">
        </label>
        <label class="text-sm font-medium">Role <span class="text-red-600">*</span>
            <select class="erp-input mt-1" name="role_id">@foreach ($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select>
        </label>
        <label class="text-sm font-medium">Password <span class="text-red-600">*</span>
            <input class="erp-input mt-1" type="password" name="password" placeholder="At least 6 characters" required>
        </label>
        <label class="text-sm font-medium">Status
            <select class="erp-input mt-1" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
        </label>
        <button class="erp-btn self-end">Create user</button>
    </form>
    <x-bulk-bar module="users" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'users.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'users.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Update</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $user->id }}"></td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role?->name ?? 'Unassigned' }}</td>
                    <td>{{ ucfirst($user->status) }}</td>
                    <td>
                        <form method="POST" action="{{ route('users.update', $user) }}" class="flex flex-wrap gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="name" value="{{ $user->name }}">
                            <input type="hidden" name="email" value="{{ $user->email }}">
                            <input type="hidden" name="phone" value="{{ $user->phone }}">
                            <select class="erp-input w-40" name="role_id">@foreach ($roles as $role)<option value="{{ $role->id }}" @selected($user->role_id == $role->id)>{{ $role->name }}</option>@endforeach</select>
                            <select class="erp-input w-28" name="status"><option value="active" @selected($user->status==='active')>Active</option><option value="inactive" @selected($user->status==='inactive')>Inactive</option></select>
                            <button class="erp-btn-secondary">Update</button>
                        </form>
                    </td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'Change Status', 'url' => route('users.status', $user), 'method' => 'POST', 'icon' => '🔁', 'permission' => 'users.manage', 'confirm' => 'Change this user status?'],
                            ['label' => 'Delete', 'url' => route('users.destroy', $user), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'users.manage', 'danger' => true, 'confirm' => 'Delete this user account?', 'show' => $user->id !== auth()->id()],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No users found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
