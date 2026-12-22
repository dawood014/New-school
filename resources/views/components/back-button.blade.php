@props([
    'fallback' => null,
    'label' => 'Back',
])

@php
    $href = \App\Support\Navigation::backUrl(is_string($fallback) ? $fallback : null);
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class('erp-back') }}
    data-erp-back
    aria-label="Go back to the previous page"
>
    <svg class="erp-back-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <path d="M12.5 4.5 7 10l5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span>{{ $label }}</span>
</a>
