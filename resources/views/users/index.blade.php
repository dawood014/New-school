@extends('layouts.app')
@section('title', 'Users and roles')
@section('content')
    <form method="POST" action="{{ route('users.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
        @csrf
        <input class="erp-input" name="name" placeholder="Full name" required>
        <input class="erp-input" type="email" name="email" placeholder="Email" required>
        <input class="erp-input" name="phone" placeholder="Phone">
        <select class="erp-input" name="role_id">@foreach ($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select>
        <input class="erp-input" type="password" name="password" placeholder="Password" required>
        <select class="erp-input" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
        <button class="erp-btn">Create user</button>
    </form>
    <x-bulk-bar module="users" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'users.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'users.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th><input type="checkbox" data-select-all></th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Update</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach ($users as $user)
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
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
