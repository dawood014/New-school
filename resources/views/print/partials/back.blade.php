@php
    $printBack = \App\Support\Navigation::printBackUrl();
@endphp
<p class="no-print" style="margin: 0 0 1rem;">
    <a href="{{ $printBack }}" class="erp-back" aria-label="Go back to the previous page">
        <svg class="erp-back-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true" width="16" height="16">
            <path d="M12.5 4.5 7 10l5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>Back</span>
    </a>
</p>
<style>
    @media print {
        .no-print { display: none !important; }
    }
</style>
