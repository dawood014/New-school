@extends('layouts.app')
@section('title', 'Academic sessions')
@section('content')
    <form method="POST" action="{{ route('sessions.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-4">
        @csrf
        <input class="erp-input" name="name" placeholder="2026-2027" required>
        <input class="erp-input" type="date" name="start_date" required>
        <input class="erp-input" type="date" name="end_date" required>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_current" value="1"> Current</label>
        <button class="erp-btn">Create session</button>
    </form>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Current</th><th></th></tr></thead>
            <tbody>
            @foreach ($sessions as $session)
                <tr>
                    <td>{{ $session->name }}</td>
                    <td>{{ $session->start_date->format('d M Y') }}</td>
                    <td>{{ $session->end_date->format('d M Y') }}</td>
                    <td>{{ $session->is_current ? 'Yes' : 'No' }}</td>
                    <td>
                        @unless($session->is_current)
                            <form method="POST" action="{{ route('sessions.update', $session) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $session->name }}">
                                <input type="hidden" name="start_date" value="{{ $session->start_date->toDateString() }}">
                                <input type="hidden" name="end_date" value="{{ $session->end_date->toDateString() }}">
                                <input type="hidden" name="is_current" value="1">
                                <button class="text-blue-600">Make current</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
