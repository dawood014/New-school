@extends('layouts.app')
@section('title', 'Students')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search students">
            <select class="erp-input w-40" name="class_id">
                <option value="">All classes</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        @if (auth()->user()->hasPermission('students.manage'))
            <a class="erp-btn" href="{{ route('students.create') }}">Register student</a>
        @endif
    </div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Admission</th><th>Name</th><th>Class</th><th>Parent</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($students as $student)
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->fullName() }}</td>
                    <td>{{ $student->schoolClass?->name }} / {{ $student->section?->name }}</td>
                    <td>{{ $student->parentGuardian?->fullName() ?? '—' }}</td>
                    <td>{{ ucfirst($student->status) }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('students.show', $student) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No students found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $students->links() }}</div>
@endsection
