@extends('layouts.app')
@section('title', 'Academic sessions')
@section('content')
    <form method="POST" action="{{ route('sessions.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-4">
        @csrf
        <input class="erp-input" name="name" placeholder="2026-2027" required>
        <input class="erp-input" type="date" name="start_date" required>
        <input class="erp-input" type="date" name="end_date" required>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_current" value="1"> Current</label>
        <button class="erp-btn">Create session</button>
    </form>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Current</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td>{{ $session->name }}</td>
                    <td>{{ $session->start_date->format('d M Y') }}</td>
                    <td>{{ $session->end_date->format('d M Y') }}</td>
                    <td>{{ $session->is_current ? 'Yes' : 'No' }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="array_values(array_filter([
                            ! $session->is_current ? ['label' => 'Make Current', 'url' => route('sessions.update', $session), 'method' => 'PUT', 'icon' => '🔁', 'permission' => 'sessions.manage', 'confirm' => 'Make this the current academic session?', 'fields' => ['name' => $session->name, 'start_date' => $session->start_date->toDateString(), 'end_date' => $session->end_date->toDateString(), 'is_current' => 1]] : null,
                            ! $session->is_current ? ['label' => 'Delete', 'url' => route('sessions.destroy', $session), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'sessions.manage', 'danger' => true, 'confirm' => 'Delete this academic session?'] : null,
                        ]))" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No academic sessions created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
