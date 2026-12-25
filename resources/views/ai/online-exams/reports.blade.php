@extends('layouts.app')
@section('title', 'Reports '.$exam->title)
@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a class="erp-btn-secondary" href="{{ route('online-exams.show', $exam) }}">Back</a>
        <a class="erp-btn-secondary" href="{{ route('online-exams.results.export', $exam) }}">Export CSV</a>
        <a class="erp-btn-secondary" href="{{ route('online-exams.pdf', $exam) }}">Export PDF</a>
    </div>
    <div class="grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Class</p><p class="mt-2 font-semibold">{{ $exam->schoolClass?->name }} {{ $exam->section?->name }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Subject</p><p class="mt-2 font-semibold">{{ $exam->subject?->name }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Published results</p><p class="mt-2 font-semibold">{{ $exam->results->where('status', 'published')->count() }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Class-wise and subject-wise results</div>
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Class</th><th>Subject</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($exam->results as $result)
                <tr>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->student?->schoolClass?->name }} {{ $result->student?->section?->name }}</td>
                    <td>{{ $exam->subject?->name }}</td>
                    <td>{{ $result->obtained_marks }} / {{ $result->total_marks }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade() }}</td>
                    <td>{{ $result->passed() ? 'Pass' : 'Fail' }} · {{ $result->status }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center text-slate-500">No results calculated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
