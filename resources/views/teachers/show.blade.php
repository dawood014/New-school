@extends('layouts.app')
@section('title', $teacher->fullName())
@section('content')
    <div class="erp-card p-6">
        <div class="flex justify-between">
            <div>
                <p class="text-sm text-slate-500">{{ $teacher->employee_id }}</p>
                <h3 class="text-2xl font-semibold">{{ $teacher->fullName() }}</h3>
                <p class="text-sm text-slate-600">{{ $teacher->qualification }} · {{ $teacher->specialization }}</p>
            </div>
            @if (auth()->user()->hasPermission('teachers.manage'))
                <a class="erp-btn-secondary" href="{{ route('teachers.edit', $teacher) }}">Edit</a>
            @endif
        </div>
        <dl class="mt-6 grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-slate-500">Email</dt><dd>{{ $teacher->email }}</dd></div>
            <div><dt class="text-slate-500">Phone</dt><dd>{{ $teacher->phone ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Joining date</dt><dd>{{ optional($teacher->joining_date)->format('d M Y') ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd>{{ ucfirst($teacher->status) }}</dd></div>
        </dl>
        <h4 class="mt-6 font-semibold">Class teacher assignments</h4>
        <ul class="mt-2 text-sm">
            @forelse ($teacher->classSections as $assignment)
                <li>{{ $assignment->schoolClass?->name }} / {{ $assignment->section?->name }}</li>
            @empty
                <li class="text-slate-500">No class teacher assignment.</li>
            @endforelse
        </ul>
    </div>
@endsection
