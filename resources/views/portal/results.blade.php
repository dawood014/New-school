@extends('layouts.app')
@section('title', 'Results')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Student</th><th>Percentage</th><th>Grade</th><th>Position</th></tr></thead>
            <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result->examination?->name }}</td>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade }}</td>
                    <td>{{ $result->position }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No published results.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
