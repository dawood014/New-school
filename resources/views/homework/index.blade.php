@extends('layouts.app')
@section('title', 'Homework')
@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search homework">
        <button class="erp-btn-secondary" type="submit">Search</button>
    </form>
    @if (auth()->user()->hasPermission('homework.manage'))
        <form method="POST" action="{{ route('homework.store') }}" enctype="multipart/form-data" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
            @csrf
            <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
            <select class="erp-input" name="section_id">@foreach ($sections as $section)<option value="{{ $section->id }}">{{ $section->name }}</option>@endforeach</select>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            <input class="erp-input" name="title" placeholder="Title" required>
            <input class="erp-input" type="date" name="assigned_date" value="{{ now()->toDateString() }}" required>
            <input class="erp-input" type="date" name="due_date" required>
            <textarea class="erp-input md:col-span-3" name="description" placeholder="Instructions" required></textarea>
            <input class="erp-input" type="file" name="attachment">
            <button class="erp-btn">Assign homework</button>
        </form>
    @endif
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Due</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($homeworks as $homework)
                <tr>
                    <td>{{ $homework->title }}</td>
                    <td>{{ $homework->schoolClass?->name }} {{ $homework->section?->name }}</td>
                    <td>{{ $homework->subject?->name }}</td>
                    <td>{{ $homework->due_date->format('d M Y') }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('homework.show', $homework), 'icon' => '👁'],
                            ['label' => 'View Submissions', 'url' => route('homework.show', $homework), 'icon' => '📥', 'permission' => 'homework.manage'],
                            ['label' => 'Download Attachment', 'url' => $homework->attachment_path ? asset('storage/'.$homework->attachment_path) : route('homework.show', $homework), 'icon' => '⬇', 'show' => (bool) $homework->attachment_path, 'target' => '_blank'],
                            ['label' => 'Delete', 'url' => route('homework.destroy', $homework), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'homework.manage', 'danger' => true, 'confirm' => 'Delete this homework assignment?'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No homework assigned.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $homeworks->links() }}</div>
@endsection
