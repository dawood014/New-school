@extends('layouts.app')
@section('title', 'Sections')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('sections.store') }}" class="erp-card flex gap-2 p-4">
            @csrf
            <input class="erp-input" name="name" placeholder="Section name" required>
            <button class="erp-btn">Add section</button>
        </form>
        <x-import-toolbar module="sections" />
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Students</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach ($sections as $section)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('sections.update', $section) }}" class="flex gap-2">
                            @csrf @method('PUT')
                            <input class="erp-input" name="name" value="{{ $section->name }}">
                            <button class="erp-btn-secondary">Save</button>
                        </form>
                    </td>
                    <td>{{ $section->students_count }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'Edit', 'url' => route('sections.index'), 'icon' => '✎', 'permission' => 'classes.manage'],
                            ['label' => 'Delete', 'url' => route('sections.destroy', $section), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'classes.manage', 'danger' => true, 'confirm' => 'Delete this section?'],
                        ]" />
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
