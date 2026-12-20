@extends('layouts.app')
@section('title', 'Marks · '.$examSubject->subject?->name)
@section('content')
    <form method="POST" action="{{ route('exams.marks.store', [$exam, $examSubject]) }}" class="erp-card overflow-hidden">
        @csrf
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Marks / {{ $examSubject->total_marks }}</th><th>Absent</th><th>Remarks</th></tr></thead>
            <tbody>
            @foreach ($students as $student)
                @php $mark = $marks[$student->id] ?? null; @endphp
                <tr>
                    <td>{{ $student->fullName() }}</td>
                    <td><input class="erp-input" type="number" step="0.01" name="marks[{{ $student->id }}][obtained_marks]" value="{{ $mark->obtained_marks ?? '' }}"></td>
                    <td><input type="checkbox" name="marks[{{ $student->id }}][is_absent]" value="1" @checked($mark?->is_absent)></td>
                    <td><input class="erp-input" name="marks[{{ $student->id }}][remarks]" value="{{ $mark->remarks ?? '' }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if (auth()->user()->hasPermission('exams.manage'))
            <div class="p-4"><button class="erp-btn">Save marks</button></div>
        @endif
    </form>
@endsection
