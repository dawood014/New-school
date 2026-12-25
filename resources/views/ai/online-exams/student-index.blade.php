@extends('layouts.app')
@section('title', 'My Online Exams')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Subject</th><th>Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($exams as $exam)
                @php $attempt = $attempts[$exam->id] ?? null; @endphp
                <tr>
                    <td>{{ $exam->title }}</td>
                    <td>{{ $exam->subject?->name }}</td>
                    <td>{{ $exam->exam_date->format('d M Y') }}</td>
                    <td>{{ $attempt?->status ?? ($exam->status === 'announced' ? 'Announced' : ($exam->isPaused() ? 'Paused' : ($exam->isOpenNow() ? 'Open' : ucfirst($exam->status)))) }}</td>
                    <td><a class="text-blue-600" href="{{ route('my-exams.show', $exam) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No online examinations are available for your class.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Published results</div>
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Result</th><th></th></tr></thead>
            <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result->exam?->title }} · {{ $result->exam?->subject?->name }}</td>
                    <td>{{ $result->obtained_marks }} / {{ $result->total_marks }}</td>
                    <td>{{ $result->percentage }}</td>
                    <td>{{ $result->grade() }}</td>
                    <td>{{ $result->passed() ? 'Pass' : 'Fail' }}</td>
                    <td><a class="text-blue-600" href="{{ route('my-exams.results.pdf', $result) }}">PDF</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No published online results yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
