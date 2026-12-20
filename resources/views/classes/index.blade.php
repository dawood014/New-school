@extends('layouts.app')
@section('title', 'Classes & Sections')
@section('content')
    <div class="mb-4 flex justify-between">
        <a class="erp-btn-secondary" href="{{ route('sections.index') }}">Manage sections</a>
        <a class="erp-btn" href="{{ route('classes.create') }}">Create class</a>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($classes as $class)
            <a href="{{ route('classes.show', $class) }}" class="erp-card p-5 hover:border-blue-300">
                <h3 class="text-lg font-semibold">{{ $class->name }}</h3>
                <p class="text-sm text-slate-500">{{ $class->students_count }} students</p>
                <p class="mt-2 text-sm">Sections: {{ $class->classSections->pluck('section.name')->filter()->join(', ') ?: 'None' }}</p>
            </a>
        @empty
            <p class="text-slate-500">No classes created yet.</p>
        @endforelse
    </div>
@endsection
