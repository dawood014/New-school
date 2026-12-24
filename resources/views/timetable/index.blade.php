@extends('layouts.app')
@section('title', 'Timetable')
@section('content')
    <div class="mb-4 flex justify-end"><x-import-toolbar module="timetable" /></div>
    <form method="GET" class="erp-card mb-4 flex flex-wrap gap-2 p-4">
        <select class="erp-input w-40" name="class_id"><option value="">All classes</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name }}</option>@endforeach</select>
        <select class="erp-input w-40" name="section_id"><option value="">All sections</option>@foreach ($sections as $section)<option value="{{ $section->id }}" @selected($sectionId == $section->id)>{{ $section->name }}</option>@endforeach</select>
        <button class="erp-btn-secondary">Filter</button>
    </form>

    @if (auth()->user()->hasPermission('timetable.manage'))
        @php $editing = $editSlot ?? null; @endphp
        <form method="POST" action="{{ $editing ? route('timetable.update', $editing) : route('timetable.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-4">
            @csrf
            @if ($editing) @method('PUT') @endif
            <h3 class="md:col-span-4 font-semibold">{{ $editing ? 'Edit lesson' : 'Create lesson' }}</h3>
            <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(old('school_class_id', $editing?->school_class_id) == $class->id)>{{ $class->name }}</option>@endforeach</select>
            <select class="erp-input" name="section_id">@foreach ($sections as $section)<option value="{{ $section->id }}" @selected(old('section_id', $editing?->section_id) == $section->id)>{{ $section->name }}</option>@endforeach</select>
            <select class="erp-input" name="subject_id">@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id', $editing?->subject_id) == $subject->id)>{{ $subject->name }}</option>@endforeach</select>
            <select class="erp-input" name="teacher_id"><option value="">Teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('teacher_id', $editing?->teacher_id) == $teacher->id)>{{ $teacher->fullName() }}</option>@endforeach</select>
            <select class="erp-input" name="day_of_week">@foreach ($days as $num => $label)<option value="{{ $num }}" @selected(old('day_of_week', $editing?->day_of_week) == $num)>{{ $label }}</option>@endforeach</select>
            <input class="erp-input" type="time" name="start_time" value="{{ old('start_time', $editing ? substr($editing->start_time, 0, 5) : '') }}" required>
            <input class="erp-input" type="time" name="end_time" value="{{ old('end_time', $editing ? substr($editing->end_time, 0, 5) : '') }}" required>
            <input class="erp-input" name="room" placeholder="Room" value="{{ old('room', $editing?->room) }}">
            <button class="erp-btn">{{ $editing ? 'Update lesson' : 'Add lesson' }}</button>
            @if ($editing)
                <a class="erp-btn-secondary" href="{{ route('timetable.index') }}">Cancel edit</a>
            @endif
        </form>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($days as $num => $label)
            <div class="erp-card p-4">
                <h3 class="font-semibold">{{ $label }}</h3>
                <div class="mt-3 space-y-2 text-sm">
                    @forelse ($slots[$num] ?? [] as $slot)
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            @php
                                $className = $slot->schoolClass?->name ?: '';
                                $sectionName = $slot->section?->name ?: '';
                                $classLabel = $className;
                                if ($sectionName !== '' && ($className === '' || (! str_ends_with($className, $sectionName) && ! str_contains($className, ' - '.$sectionName)))) {
                                    $classLabel = trim($className.' '.$sectionName);
                                }
                            @endphp
                            <p class="font-medium">{{ $slot->subject?->name }} · {{ $classLabel }}</p>
                            <p class="text-slate-500">{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }} · {{ $slot->teacher?->fullName() ?? 'Unassigned' }} · {{ $slot->room ?: 'No room' }}</p>
                            <div class="mt-2 flex justify-end">
                                <x-action-menu :actions="[
                                    ['label' => 'Edit', 'url' => route('timetable.index', ['edit' => $slot->id, 'class_id' => $slot->school_class_id, 'section_id' => $slot->section_id]), 'icon' => '✎', 'permission' => 'timetable.manage'],
                                    ['label' => 'View Details', 'url' => route('timetable.index', ['class_id' => $slot->school_class_id, 'section_id' => $slot->section_id]), 'icon' => '👁'],
                                    ['label' => 'Delete', 'url' => route('timetable.destroy', $slot), 'method' => 'DELETE', 'icon' => '🗑', 'permission' => 'timetable.manage', 'danger' => true, 'confirm' => 'Remove this timetable slot?'],
                                ]" />
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500">No lessons.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection
