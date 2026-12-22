@extends('layouts.app')
@section('title', 'Import history')
@section('content')
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Import ID</th>
                    <th>Module</th>
                    <th>Filename</th>
                    <th>Uploaded by</th>
                    <th>Uploaded at</th>
                    <th>Total</th>
                    <th>Successful</th>
                    <th>Failed</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($batches as $batch)
                <tr>
                    <td>#{{ $batch->id }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $batch->module)) }}</td>
                    <td>{{ $batch->original_filename }}</td>
                    <td>{{ $batch->uploader?->name ?? '—' }}</td>
                    <td>{{ $batch->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $batch->total_rows }}</td>
                    <td>{{ $batch->successful_rows }}</td>
                    <td>{{ $batch->failed_rows }}</td>
                    <td>{{ ucfirst($batch->status) }}</td>
                    <td class="text-right">
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('imports.show', $batch), 'icon' => '👁'],
                            ['label' => 'Download Error Report', 'url' => route('imports.errors', $batch), 'icon' => '⬇'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-8 text-center text-slate-500">No import operations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $batches->links() }}</div>
@endsection
