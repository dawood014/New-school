@extends('layouts.app')
@section('title', 'Student report')
@section('content')
    <div class="mb-4"><a class="erp-btn" href="{{ route('reports.students.export') }}">Export CSV</a></div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Admission</th><th>Name</th><th>Class</th><th>Parent</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach ($students as $student)
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->fullName() }}</td>
                    <td>{{ $student->schoolClass?->name }} {{ $student->section?->name }}</td>
                    <td>{{ $student->parentGuardian?->fullName() ?? '—' }}</td>
                    <td>{{ ucfirst($student->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('students.show', $student), 'icon' => '👁', 'permission' => 'students.view'],
                            ['label' => 'Print', 'url' => route('students.print', $student), 'icon' => '🖨', 'permission' => 'students.view', 'target' => '_blank'],
                        ]" />
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
