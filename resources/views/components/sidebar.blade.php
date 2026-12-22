@props(['mobile' => false])

@php
    $menu = \App\Support\SidebarMenu::items();
@endphp

<nav class="{{ $mobile ? 'erp-mobile-nav' : 'erp-sidebar-nav' }}" aria-label="Main navigation">
    @foreach ($menu as $item)
        @if (($item['type'] ?? '') === 'link')
            <a href="{{ route($item['route']) }}" class="erp-nav-link {{ ! empty($item['active']) ? 'is-active' : '' }}">
                <x-nav-icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        @else
            <details class="erp-nav-group" @if (! empty($item['open'])) open @endif>
                <summary class="erp-nav-parent {{ ! empty($item['open']) ? 'is-active' : '' }}">
                    <span class="erp-nav-parent-label">
                        <x-nav-icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                    </span>
                    <span class="erp-nav-caret" aria-hidden="true"></span>
                </summary>
                <div class="erp-nav-children">
                    @foreach ($item['children'] as $child)
                        <a href="{{ route($child['route']) }}" class="erp-nav-sublink {{ ! empty($child['active']) ? 'is-active' : '' }}">
                            <span>{{ $child['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
</nav>
