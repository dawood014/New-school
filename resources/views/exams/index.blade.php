@extends('layouts.app')
@section('title', 'Examinations')
@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="erp-input w-64" name="search" value="{{ request('search') }}" placeholder="Search examinations">
        <select class="erp-input w-40" name="status">
            <option value="">All statuses</option>
            <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
        </select>
        <button class="erp-btn-secondary" type="submit">Search</button>
    </form>
    @if (auth()->user()->hasPermission('exams.manage'))
        <form method="POST" action="{{ route('exams.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-3">
            @csrf
            <select class="erp-input" name="academic_session_id">@foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select>
            <input class="erp-input" name="name" placeholder="Examination name" required>
            <select class="erp-input" name="type"><option value="term">Term</option><option value="midterm">Midterm</option><option value="final">Final</option><option value="quiz">Quiz</option></select>
            <input class="erp-input" type="date" name="start_date" required>
            <input class="erp-input" type="date" name="end_date" required>
            <button class="erp-btn">Create examination</button>
        </form>
    @endif
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Session</th><th>Dates</th><th>Subjects</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($exams as $exam)
                <tr>
                    <td>{{ $exam->name }}</td>
                    <td>{{ $exam->academicSession?->name }}</td>
                    <td>{{ $exam->start_date->format('d M') }} - {{ $exam->end_date->format('d M Y') }}</td>
                    <td>{{ $exam->subjects_count }}</td>
                    <td>{{ ucfirst($exam->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('exams.show', $exam), 'icon' => '👁'],
                            ['label' => 'Enter Marks / Results', 'url' => route('exams.show', $exam), 'icon' => '📝', 'permission' => 'exams.manage'],
                            ['label' => 'Print', 'url' => route('exams.print', $exam), 'icon' => '🖨', 'target' => '_blank'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No examinations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $exams->links() }}</div>
@endsection
