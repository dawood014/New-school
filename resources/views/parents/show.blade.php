@extends('layouts.app')
@section('title', $parent->fullName())
@section('content')
    <div class="erp-card p-6">
        <div class="flex justify-between">
            <div>
                <h3 class="text-2xl font-semibold">{{ $parent->fullName() }}</h3>
                <p class="text-sm text-slate-600">{{ ucfirst($parent->relation) }} · {{ $parent->phone }}</p>
            </div>
            @if (auth()->user()->hasPermission('parents.manage'))
                <a class="erp-btn-secondary" href="{{ route('parents.edit', $parent) }}">Edit</a>
            @endif
        </div>
        <h4 class="mt-6 font-semibold">Children</h4>
        <ul class="mt-2 text-sm">
            @forelse ($parent->students as $student)
                <li><a class="text-blue-600" href="{{ route('students.show', $student) }}">{{ $student->fullName() }}</a> · {{ $student->schoolClass?->name }} {{ $student->section?->name }}</li>
            @empty
                <li class="text-slate-500">No linked students.</li>
            @endforelse
        </ul>
    </div>
@endsection
