@extends('layouts.app')
@section('title', 'My profile')
@section('content')
    <div class="erp-card p-6">
        <h3 class="text-xl font-semibold">{{ $user->name }}</h3>
        <p class="text-sm text-slate-500">{{ $user->role?->name }} · {{ $user->email }}</p>
        @if ($user->student)
            <p class="mt-4">Class: {{ $user->student->schoolClass?->name }} {{ $user->student->section?->name }}</p>
            <p>Admission no: {{ $user->student->admission_no }}</p>
        @endif
        @if ($user->teacher)
            <p class="mt-4">Employee ID: {{ $user->teacher->employee_id }}</p>
            <p>Specialization: {{ $user->teacher->specialization }}</p>
        @endif
        @if ($user->parentGuardian)
            <h4 class="mt-4 font-semibold">Children</h4>
            <ul class="mt-2 text-sm">@foreach ($user->parentGuardian->students as $student)<li>{{ $student->fullName() }} · {{ $student->schoolClass?->name }}</li>@endforeach</ul>
        @endif
    </div>
@endsection
