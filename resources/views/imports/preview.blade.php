@extends('layouts.app')
@section('title', 'Import preview')
@section('content')
    <div class="mb-4 grid gap-3 md:grid-cols-5">
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Total rows</p><p class="text-2xl font-semibold">{{ $batch->total_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Valid rows</p><p class="text-2xl font-semibold">{{ $batch->valid_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Invalid rows</p><p class="text-2xl font-semibold">{{ $batch->invalid_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Duplicate records</p><p class="text-2xl font-semibold">{{ $batch->duplicate_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Missing / errors</p><p class="text-2xl font-semibold">{{ $batch->invalid_rows }}</p></div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        <a class="erp-btn-secondary" href="{{ route('imports.errors', $batch) }}">Download Error Report</a>
        <a class="erp-btn-secondary" href="{{ route('imports.create', $batch->module) }}">Upload another file</a>
    </div>

    <form method="POST" action="{{ route('imports.confirm', $batch) }}" class="erp-card mb-6 space-y-3 p-5">
        @csrf
        <input type="hidden" name="confirm_token" value="{{ $batch->confirm_token }}">
        <h3 class="font-semibold">Review and confirm import</h3>
        <p class="text-sm text-slate-600">Valid rows will be imported. Duplicate rows follow the selected strategy. Existing records are never overwritten silently.</p>
        <select class="erp-input max-w-md" name="duplicate_strategy">
            <option value="skip" @selected($batch->duplicate_strategy === 'skip')>Skip duplicate records</option>
            <option value="update" @selected($batch->duplicate_strategy === 'update')>Update existing records where authorized</option>
            <option value="stop" @selected($batch->duplicate_strategy === 'stop')>Stop the import if critical errors exist</option>
        </select>
        <button class="erp-btn" data-confirm="Import the valid records now?">Import Records</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Excel Row</th><th>Status</th><th>Action</th><th>Record</th><th>Errors</th></tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->row_number }}</td>
                    <td>{{ ucfirst($row->status) }}</td>
                    <td>{{ $row->action }}</td>
                    <td class="max-w-md truncate text-xs">{{ collect($row->payload)->map(fn ($value, $key) => $key.': '.$value)->join(' · ') }}</td>
                    <td class="text-sm text-red-600">
                        @foreach (($row->errors ?? []) as $error)
                            <div>{{ $error['field'] ?? 'row' }}: {{ $error['message'] ?? 'Invalid' }}</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
