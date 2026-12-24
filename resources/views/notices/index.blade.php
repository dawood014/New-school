@extends('layouts.app')
@section('title', 'Notices')
@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search notices">
        <button class="erp-btn-secondary" type="submit">Search</button>
    </form>
    @if (($notifications ?? collect())->isNotEmpty())
        <div class="erp-card mb-6 p-5">
            <h3 class="font-semibold">Your notice notifications</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($notifications as $notification)
                    <li class="rounded-xl bg-slate-50 px-3 py-2">{{ $notification->notice?->title }} · {{ $notification->created_at?->format('d M Y H:i') }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (auth()->user()->hasPermission('notices.manage'))
        @php $editing = $editNotice ?? null; @endphp
        <form method="POST" action="{{ $editing ? route('notices.update', $editing) : route('notices.store') }}" class="erp-card mb-6 space-y-3 p-5">
            @csrf
            @if ($editing) @method('PUT') @endif
            <h3 class="font-semibold">{{ $editing ? 'Edit notice' : 'Create notice' }}</h3>
            <input class="erp-input" name="title" placeholder="Title" value="{{ old('title', $editing?->title) }}" required>
            <textarea class="erp-input" name="body" rows="4" required>{{ old('body', $editing?->body) }}</textarea>
            <div class="grid gap-3 md:grid-cols-3">
                <select class="erp-input" name="audience">
                    @foreach (['all' => 'Everyone', 'teachers' => 'Teachers', 'students' => 'Students', 'parents' => 'Parents', 'staff' => 'Staff'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('audience', $editing?->audience) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input class="erp-input" type="datetime-local" name="expires_at" value="{{ old('expires_at', optional($editing?->expires_at)->format('Y-m-d\TH:i')) }}">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $editing?->is_published ?? true))> Publish now</label>
            </div>
            @unless ($editing)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify" value="1"> Send notifications after publishing</label>
            @endunless
            <button class="erp-btn">{{ $editing ? 'Update notice' : 'Save notice' }}</button>
            @if ($editing)
                <a class="erp-btn-secondary" href="{{ route('notices.index') }}">Cancel edit</a>
            @endif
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
                            ['label' => 'Edit', 'url' => route('notices.index', ['edit' => $notice->id]), 'icon' => '✎', 'permission' => 'notices.manage'],
                            ['label' => $notice->is_published ? 'Unpublish' : 'Publish', 'url' => route('notices.toggle', $notice), 'method' => 'POST', 'icon' => '🔁', 'permission' => 'notices.manage', 'confirm' => 'Change the publish status of this notice?'],
                            ['label' => 'Send / Notify', 'url' => route('notices.notify', $notice), 'method' => 'POST', 'icon' => '📣', 'permission' => 'notices.manage', 'confirm' => 'Send notifications for this notice?'],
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
