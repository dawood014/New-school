@extends('layouts.app')
@section('title', $homework->title)
@section('content')
    <div class="erp-card p-6">
        <p class="text-sm text-slate-500">{{ $homework->schoolClass?->name }} {{ $homework->section?->name }} · {{ $homework->subject?->name }}</p>
        <p class="mt-3">{{ $homework->description }}</p>
        <p class="mt-2 text-sm text-slate-500">Due {{ $homework->due_date->format('d M Y') }}</p>
    </div>

    @if (auth()->user()->hasRole('student'))
        <form method="POST" action="{{ route('homework.submit', $homework) }}" enctype="multipart/form-data" class="erp-card mt-4 space-y-3 p-5">
            @csrf
            <textarea class="erp-input" name="content" required placeholder="Your submission"></textarea>
            <input class="erp-input" type="file" name="attachment">
            <button class="erp-btn">Submit homework</button>
        </form>
    @endif

    @if (auth()->user()->hasPermission('homework.manage'))
        <div class="erp-card mt-4 overflow-hidden">
            <table class="erp-table">
                <thead><tr><th>Student</th><th>Submitted</th><th>Marks</th><th></th></tr></thead>
                <tbody>
                @forelse ($homework->submissions as $submission)
                    <tr>
                        <td>{{ $submission->student?->fullName() }}</td>
                        <td>{{ optional($submission->submitted_at)->format('d M Y H:i') }}</td>
                        <td>{{ $submission->marks ?? '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('homework.grade', [$homework, $submission]) }}" class="flex gap-2">
                                @csrf
                                <input class="erp-input w-24" type="number" step="0.01" name="marks" value="{{ $submission->marks }}" required>
                                <input class="erp-input" name="feedback" value="{{ $submission->feedback }}" placeholder="Feedback">
                                <button class="erp-btn-secondary">Grade</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">No submissions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
