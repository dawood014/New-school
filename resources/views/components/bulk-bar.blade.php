@props(['module', 'actions' => []])
@php
    $visible = collect($actions)->filter(function ($action) {
        return empty($action['permission']) || auth()->user()->hasPermission($action['permission']);
    });
@endphp
@if ($visible->isNotEmpty())
    <div class="erp-bulk-bar mb-3 hidden" data-bulk-bar>
        <form method="POST" action="{{ route('bulk.store', $module) }}" class="flex flex-wrap items-center gap-2" data-bulk-form>
            @csrf
            <div data-bulk-ids></div>
            <span class="text-sm text-slate-600"><span data-bulk-count>0</span> selected</span>
            <select class="erp-input w-48" name="action" required>
                <option value="">Bulk action</option>
                @foreach ($visible as $action)
                    <option value="{{ $action['value'] }}">{{ $action['label'] }}</option>
                @endforeach
            </select>
            @if ($visible->contains(fn ($action) => $action['value'] === 'notify'))
                <input class="erp-input w-64" name="message" placeholder="Notification message">
            @endif
            <button class="erp-btn" type="submit" data-confirm="Apply this bulk action to the selected records?">Apply</button>
        </form>
    </div>
@endif
