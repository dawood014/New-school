@extends('layouts.app')
@section('title', $parent->fullName())
@section('content')
    <div class="erp-card p-6">
        <div class="flex justify-between">
            <div>
                <h3 class="text-2xl font-semibold">{{ $parent->fullName() }}</h3>
                <p class="text-sm text-slate-600">{{ ucfirst($parent->relation) }} · {{ $parent->phone }} · {{ ucfirst($parent->status ?? 'active') }}</p>
            </div>
            @if (auth()->user()->hasPermission('parents.manage'))
                <a class="erp-btn-secondary" href="{{ route('parents.edit', $parent) }}">Edit</a>
            @endif
        </div>
        <div id="contact" class="mt-6">
            <h4 class="font-semibold">Contact information</h4>
            <dl class="mt-3 grid gap-3 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Phone</dt><dd>{{ $parent->phone }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd>{{ $parent->email ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Occupation</dt><dd>{{ $parent->occupation ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Address</dt><dd>{{ $parent->address ?: '—' }}</dd></div>
            </dl>
        </div>
        <div id="students" class="mt-6">
            <h4 class="font-semibold">Linked students</h4>
            <ul class="mt-2 text-sm">
                @forelse ($parent->students as $student)
                    <li><a class="text-blue-600" href="{{ route('students.show', $student) }}">{{ $student->fullName() }}</a> · {{ $student->schoolClass?->name }} {{ $student->section?->name }}</li>
                @empty
                    <li class="text-slate-500">No linked students.</li>
                @endforelse
            </ul>
        </div>
        <div id="related" class="mt-6">
            <h4 class="font-semibold">Related information</h4>
            <p class="mt-2 text-sm text-slate-600">Portal login: {{ $parent->user?->email ?: 'No login created' }}</p>
            <a class="erp-btn-secondary mt-3 inline-flex" href="{{ route('parents.print', $parent) }}" target="_blank">Print profile</a>
        </div>
    </div>
@endsection
