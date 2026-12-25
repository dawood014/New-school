@extends('layouts.app')
@section('title', 'Import #'.$batch->id)
@section('content')
    @if (in_array($batch->status, ['queued', 'processing'], true))
        <div class="erp-card mb-4 p-5" data-import-progress data-status-url="{{ route('imports.status', $batch) }}">
            <p class="font-semibold">Import in progress</p>
            <p class="mt-1 text-sm text-slate-500" data-progress-label>{{ ucfirst($batch->status) }} · {{ $batch->processed_rows }} processed</p>
            <div class="erp-progress mt-3"><span data-progress-bar style="width: {{ $batch->progressPercent() }}%"></span></div>
        </div>
    @endif

    <div class="mb-4 grid gap-3 md:grid-cols-4">
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Module</p><p class="font-semibold">{{ $batch->module }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Successful</p><p class="font-semibold">{{ $batch->successful_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Failed</p><p class="font-semibold">{{ $batch->failed_rows }}</p></div>
        <div class="erp-card p-4"><p class="text-sm text-slate-500">Status</p><p class="font-semibold">{{ ucfirst($batch->status) }}</p></div>
    </div>
    @if (in_array($batch->module, ['questions', 'question_bank'], true))
        <p class="mb-4 text-sm text-slate-600">Import summary: {{ $batch->successful_rows }} question(s) imported successfully and {{ $batch->failed_rows }} row(s) failed. MCQ options are stored with each successful question.</p>
    @endif
    <div class="mb-4"><a class="erp-btn-secondary" href="{{ route('imports.errors', $batch) }}">Download Error Report</a></div>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Excel Row</th><th>Status</th><th>Action</th><th>Errors</th></tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->row_number }}</td>
                    <td>{{ ucfirst($row->status) }}</td>
                    <td>{{ $row->action }}</td>
                    <td class="text-sm text-red-600">
                        @foreach (($row->errors ?? []) as $error)
                            <div>{{ $error['field'] ?? 'row' }}: {{ $error['message'] ?? '' }}</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
