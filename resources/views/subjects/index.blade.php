@extends('layouts.app')
@section('title', 'Subjects')
@section('content')
    <div class="mb-4 flex justify-end"><a class="erp-btn" href="{{ route('subjects.create') }}">Add subject</a></div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Classes</th><th></th></tr></thead>
            <tbody>
            @foreach ($subjects as $subject)
                <tr>
                    <td>{{ $subject->code }}</td>
                    <td>{{ $subject->name }}</td>
                    <td>{{ ucfirst($subject->type) }}</td>
                    <td>{{ $subject->schoolClasses->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('subjects.edit', $subject) }}">Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $subjects->links() }}</div>
@endsection
