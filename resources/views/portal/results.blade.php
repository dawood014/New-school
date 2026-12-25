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

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Online examination results</div>
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Student</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($onlineResults ?? [] as $result)
                <tr>
                    <td>{{ $result->exam?->title }} · {{ $result->exam?->subject?->name }}</td>
                    <td>{{ $result->student?->fullName() }}</td>
                    <td>{{ $result->obtained_marks }} / {{ $result->total_marks }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade() }}</td>
                    <td>{{ $result->passed() ? 'Pass' : 'Fail' }}</td>
                    <td>
                        @if (auth()->user()->hasRole(['student', 'parent']))
                            <a class="text-blue-600" href="{{ route('portal.results.online-pdf', $result) }}">PDF</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No published online results.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
