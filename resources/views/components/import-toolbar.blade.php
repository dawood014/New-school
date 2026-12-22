@props(['module', 'staff' => false])
@if (auth()->user()->hasPermission('imports.manage'))
    <div class="flex flex-wrap items-center gap-2">
        <a class="erp-btn" href="{{ route('imports.create', $module) }}">Import Excel / Bulk Upload</a>
        @if ($staff)
            <a class="erp-btn-secondary" href="{{ route('imports.create', 'staff') }}">Import staff</a>
        @endif
        @if (auth()->user()->hasPermission('imports.history'))
            <a class="erp-btn-secondary" href="{{ route('imports.history') }}">Import history</a>
        @endif
    </div>
@elseif (auth()->user()->hasPermission('imports.history'))
    <a class="erp-btn-secondary" href="{{ route('imports.history') }}">Import history</a>
@endif
