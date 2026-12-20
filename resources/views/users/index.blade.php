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
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr>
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
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
