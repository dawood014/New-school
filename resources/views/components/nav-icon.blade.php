@props(['name' => 'home'])

@php
    $paths = [
        'home' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM20 19v-1a3.5 3.5 0 0 0-2.5-3.35M16.5 4.2a3.5 3.5 0 0 1 0 6.6',
        'student' => 'M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4ZM4 20a8 8 0 0 1 16 0',
        'teacher' => 'M4 19V7l8-3 8 3v12M8 10h8M8 14h5',
        'parent' => 'M8 11a3 3 0 1 0-3-3 3 3 0 0 0 3 3ZM16 11a3 3 0 1 0-3-3 3 3 0 0 0 3 3ZM3 20a5 5 0 0 1 10 0M11 20a5 5 0 0 1 10 0',
        'shield' => 'M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z',
        'book' => 'M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 0-3 3V4Zm0 16a3 3 0 0 1 3-3h11',
        'building' => 'M4 20V6l8-3 8 3v14M9 20v-6h6v6M9 9h.01M15 9h.01M9 13h.01M15 13h.01',
        'bookmark' => 'M7 4h10v16l-5-3-5 3V4Z',
        'calendar' => 'M7 4v3M17 4v3M4 9h16M6 6h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z',
        'clock' => 'M12 7v5l3 2M12 21a9 9 0 1 0-9-9 9 9 0 0 0 9 9Z',
        'clipboard' => 'M9 4h6v3H9V4Zm-3 3h12v13H6V7Z',
        'file' => 'M7 3h7l5 5v13H7V3Zm7 0v5h5',
        'monitor' => 'M4 5h16v11H4V5Zm4 15h8M12 16v4',
        'check' => 'M5 12.5 9.5 17 19 7',
        'wallet' => 'M4 7h16v12H4V7Zm12 6h4M4 7l2-3h10',
        'chart' => 'M5 19V9M12 19V5M19 19v-7',
        'megaphone' => 'M4 10v4h3l6 4V6L7 10H4Zm13 1a4 4 0 0 1 0 4',
        'chat' => 'M5 6h14v9H8l-3 3V6Z',
        'database' => 'M12 4c4.4 0 8 1.3 8 3s-3.6 3-8 3-8-1.3-8-3 3.6-3 8-3ZM4 7v5c0 1.7 3.6 3 8 3s8-1.3 8-3V7M4 12v5c0 1.7 3.6 3 8 3s8-1.3 8-3v-5',
        'cog' => 'M12 8.5A3.5 3.5 0 1 0 12 15a3.5 3.5 0 0 0 0-6.5ZM4.5 12h2M17.5 12h2M12 4.5v2M12 17.5v2M6.4 6.4l1.4 1.4M16.2 16.2l1.4 1.4M17.6 6.4l-1.4 1.4M7.8 16.2l-1.4 1.4',
    ];
    $d = $paths[$name] ?? $paths['home'];
@endphp

<svg {{ $attributes->class('erp-nav-icon') }} viewBox="0 0 24 24" fill="none" aria-hidden="true">
    <path d="{{ $d }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
