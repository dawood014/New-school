@extends('layouts.app')
@section('title', 'Examination report')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Student</th><th>Percentage</th><th>Grade</th><th>Position</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result->examination?->name }}</td>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade }}</td>
                    <td>{{ $result->position }}</td>
                    <td>{{ ucfirst($result->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No results generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
