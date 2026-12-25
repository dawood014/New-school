@props(['actions' => []])
@php
    $visible = collect($actions)->filter(function ($action) {
        if (! empty($action['permission']) && ! auth()->user()->hasPermission($action['permission'])) {
            return false;
        }
        if (array_key_exists('show', $action) && $action['show'] === false) {
            return false;
        }

        return true;
    });
@endphp
@if ($visible->isNotEmpty())
    <div class="erp-action" data-action-menu>
        <button type="button" class="erp-action-toggle" aria-label="Actions" aria-haspopup="true">⋮</button>
        <div class="erp-action-menu" hidden>
            @foreach ($visible as $action)
                @php
                    $icon = $action['icon'] ?? '•';
                    $danger = ! empty($action['danger']);
                @endphp
                @if (! empty($action['method']) && strtoupper($action['method']) !== 'GET')
                    <form method="POST" action="{{ $action['url'] }}" class="erp-action-form">
                        @csrf
                        @if (strtoupper($action['method']) !== 'POST')
                            @method($action['method'])
                        @endif
                        @foreach (($action['fields'] ?? []) as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <button
                            type="submit"
                            class="erp-action-item {{ $danger ? 'is-danger' : '' }}"
                            @if (! empty($action['confirm'])) data-confirm="{{ $action['confirm'] }}" @endif
                            @if (! empty($action['prompt'])) data-prompt="{{ $action['prompt'] }}" data-prompt-name="{{ $action['prompt_name'] ?? 'notes' }}" @endif
                        >
                            <span class="erp-action-icon">{{ $icon }}</span>
                            <span>{{ $action['label'] }}</span>
                        </button>
                    </form>
                @else
                    <a
                        href="{{ $action['url'] }}"
                        class="erp-action-item {{ $danger ? 'is-danger' : '' }}"
                        @if (! empty($action['target'])) target="{{ $action['target'] }}" @endif
                    >
                        <span class="erp-action-icon">{{ $icon }}</span>
                        <span>{{ $action['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
@endif
