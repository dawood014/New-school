@extends('layouts.app')
@section('title', 'My Attendance')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->attendance_date->format('d M Y') }}</td>
                    <td>{{ ucfirst($record->status) }}</td>
                    <td>{{ $record->remarks ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="py-8 text-center text-slate-500">No attendance records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $records->links() }}</div>
@endsection
