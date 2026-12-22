@extends('layouts.app')
@section('title', 'Import '.$definition['label'])
@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a class="erp-btn" href="{{ route('imports.template', [$module, 'xlsx']) }}">Download Excel Template</a>
        <a class="erp-btn-secondary" href="{{ route('imports.template', [$module, 'csv']) }}">Download CSV Template</a>
        @if (auth()->user()->hasPermission('imports.history'))
            <a class="erp-btn-secondary" href="{{ route('imports.history') }}">View Import History</a>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('imports.store', $module) }}" enctype="multipart/form-data" class="erp-card space-y-4 p-5 xl:col-span-2">
            @csrf
            <h3 class="font-semibold">Upload file</h3>
            <label class="erp-dropzone block" data-dropzone>
                <input class="hidden" type="file" name="file" accept=".xlsx,.xls,.csv,.txt" required data-file-input>
                <p class="font-medium">Drag and drop an Excel or CSV file here</p>
                <p class="mt-1 text-sm text-slate-500">Accepted formats: .xlsx, .xls, .csv · Maximum size 10 MB</p>
                <p class="mt-3 text-sm text-blue-700" data-file-name>No file selected</p>
            </label>
            <div>
                <label class="mb-1 block text-sm font-medium">Duplicate handling</label>
                <select class="erp-input" name="duplicate_strategy">
                    <option value="skip">Skip duplicate records</option>
                    <option value="update">Update existing records where authorized</option>
                    <option value="stop">Stop the import if critical errors exist</option>
                </select>
            </div>
            <button class="erp-btn">Preview Records</button>
        </form>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Template instructions</h3>
            <p class="mt-2 text-sm text-slate-500">Required fields: {{ implode(', ', $definition['required']) }}</p>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                @foreach ($definition['instructions'] as $instruction)
                    <li>{{ $instruction }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
