@extends('layouts.app')
@section('title', 'Notices')
@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search notices">
        <button class="erp-btn-secondary" type="submit">Search</button>
    </form>
    @if (auth()->user()->hasPermission('notices.manage'))
        <form method="POST" action="{{ route('notices.store') }}" class="erp-card mb-6 space-y-3 p-5">
            @csrf
            <input class="erp-input" name="title" placeholder="Title" required>
            <textarea class="erp-input" name="body" rows="4" required></textarea>
            <div class="grid gap-3 md:grid-cols-3">
                <select class="erp-input" name="audience">
                    <option value="all">Everyone</option>
                    <option value="teachers">Teachers</option>
                    <option value="students">Students</option>
                    <option value="parents">Parents</option>
                    <option value="staff">Staff</option>
                </select>
                <input class="erp-input" type="datetime-local" name="expires_at">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" checked> Publish now</label>
            </div>
            <button class="erp-btn">Save notice</button>
        </form>
    @endif
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>Audience</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($notices as $notice)
                <tr>
                    <td>
                        <p class="font-medium">{{ $notice->title }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($notice->body, 90) }}</p>
                    </td>
                    <td>{{ ucfirst($notice->audience) }}</td>
                    <td>{{ $notice->is_published ? 'Published' : 'Draft' }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('notices.index').'#notice-'.$notice->id, 'icon' => '👁'],
                            ['label' => $notice->is_published ? 'Unpublish' : 'Publish', 'url' => route('notices.toggle', $notice), 'method' => 'POST', 'icon' => '🔁', 'permission' => 'notices.manage', 'confirm' => 'Change the publish status of this notice?'],
                            ['label' => 'Delete', 'url' => route('notices.destroy', $notice), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'notices.manage', 'danger' => true, 'confirm' => 'Delete this notice?'],
                        ]" />
                    </td>
                </tr>
                <tr id="notice-{{ $notice->id }}" class="bg-slate-50">
                    <td colspan="4" class="text-sm text-slate-600">{{ $notice->body }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No notices available.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $notices->links() }}</div>
@endsection
