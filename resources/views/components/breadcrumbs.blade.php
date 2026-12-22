@props([
    'current' => null,
])

@php
    $crumbs = \App\Support\Navigation::breadcrumbs(is_string($current) ? $current : null);
@endphp

@if (count($crumbs))
    <nav class="erp-breadcrumbs" aria-label="Breadcrumb">
        <ol>
            @foreach ($crumbs as $index => $crumb)
                <li>
                    @if (! empty($crumb['url']) && $index !== count($crumbs) - 1)
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span aria-current="{{ $index === count($crumbs) - 1 ? 'page' : 'false' }}">{{ $crumb['label'] }}</span>
                    @endif
                    @if ($index !== count($crumbs) - 1)
                        <span class="erp-breadcrumb-sep" aria-hidden="true">/</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
