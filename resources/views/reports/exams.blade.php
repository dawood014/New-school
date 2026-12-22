@extends('layouts.app')
@section('title', 'Examination report')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Student</th><th>Percentage</th><th>Grade</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result->examination?->name }}</td>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade }}</td>
                    <td>{{ $result->position }}</td>
                    <td>{{ ucfirst($result->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Examination', 'url' => $result->examination ? route('exams.show', $result->examination) : route('reports.exams'), 'icon' => '👁', 'permission' => 'exams.view', 'show' => (bool) $result->examination],
                            ['label' => 'View Student', 'url' => $result->student ? route('students.show', $result->student).'#results' : route('reports.exams'), 'icon' => '🎓', 'permission' => 'students.view', 'show' => (bool) $result->student],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No results generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
