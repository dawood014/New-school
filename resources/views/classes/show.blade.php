@extends('layouts.app')
@section('title', $class->name)
@section('content')
    <div class="mb-4 flex gap-2">
        <a class="erp-btn-secondary" href="{{ route('classes.edit', $class) }}">Edit class</a>
    </div>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('classes.sections.assign', $class) }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Assign section</h3>
            <select class="erp-input" name="section_id">@foreach ($sections as $section)<option value="{{ $section->id }}">{{ $section->name }}</option>@endforeach</select>
            <select class="erp-input" name="class_teacher_id"><option value="">Class teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->fullName() }}</option>@endforeach</select>
            <input class="erp-input" type="number" name="capacity" value="40">
            <button class="erp-btn">Save section</button>
        </form>
        <form method="POST" action="{{ route('classes.subjects.assign', $class) }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Assign subject</h3>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>
            <select class="erp-input" name="teacher_id"><option value="">Subject teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->fullName() }}</option>@endforeach</select>
            <button class="erp-btn">Save subject</button>
        </form>
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="erp-card p-5">
            <h3 class="font-semibold">Sections</h3>
            <ul class="mt-3 text-sm">@foreach ($class->classSections as $row)<li>{{ $row->section?->name }} · Teacher: {{ $row->classTeacher?->fullName() ?? '—' }} · Capacity {{ $row->capacity }}</li>@endforeach</ul>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Subjects</h3>
            <ul class="mt-3 text-sm">@foreach ($class->subjects as $subject)<li>{{ $subject->name }}</li>@endforeach</ul>
        </div>
    </div>
@endsection
