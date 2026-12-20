@extends('layouts.app')
@section('title', 'Sections')
@section('content')
    <form method="POST" action="{{ route('sections.store') }}" class="erp-card mb-4 flex gap-2 p-4">
        @csrf
        <input class="erp-input" name="name" placeholder="Section name" required>
        <button class="erp-btn">Add section</button>
    </form>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Students</th><th></th></tr></thead>
            <tbody>
            @foreach ($sections as $section)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('sections.update', $section) }}" class="flex gap-2">
                            @csrf @method('PUT')
                            <input class="erp-input" name="name" value="{{ $section->name }}">
                            <button class="erp-btn-secondary">Save</button>
                        </form>
                    </td>
                    <td>{{ $section->students_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('sections.destroy', $section) }}">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
