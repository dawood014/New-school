<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $schoolSetting->school_name ?? config('app.name') }}</title>
    @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
    @endif
</head>
<body class="min-h-screen bg-slate-100">
    <div class="flex min-h-screen">
        <aside class="erp-sidebar hidden w-72 shrink-0 lg:flex lg:flex-col">
            <div class="border-b border-white/10 px-6 py-5">
                <p class="text-xs uppercase tracking-[0.25em] text-blue-300">School ERP</p>
                <h1 class="mt-2 text-lg font-semibold text-white">{{ $schoolSetting->school_name ?? config('app.name') }}</h1>
                <p class="mt-1 text-xs text-slate-400">{{ auth()->user()->role?->name }}</p>
            </div>
            <x-sidebar />
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-slate-200 bg-white px-4 py-4 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="mb-3 flex items-center gap-3 lg:hidden">
                            <button type="button" class="erp-menu-toggle" data-mobile-nav-open aria-controls="erp-mobile-drawer" aria-expanded="false">Menu</button>
                        </div>
                        @if (\App\Support\Navigation::shouldShowBack())
                            <div class="mb-3">
                                <x-back-button />
                            </div>
                        @endif
                        <x-breadcrumbs :current="trim($__env->yieldContent('title', 'Dashboard'))" />
                        <p class="mt-2 text-xs uppercase tracking-wide text-slate-400">@yield('eyebrow', 'School administration')</p>
                        <h2 class="text-xl font-semibold">@yield('title', 'Dashboard')</h2>
                    </div>
                    @php
                        $headerUser = auth()->user();
                        $headerPhoto = $headerUser?->photoUrl();
                    @endphp
                    <div class="erp-profile-menu self-start" data-profile-menu>
                        <button type="button" class="erp-profile-toggle" data-profile-toggle aria-expanded="false" aria-haspopup="true" aria-controls="erp-profile-dropdown">
                            <span class="erp-profile-avatar" aria-hidden="true">
                                @if ($headerPhoto)
                                    <img src="{{ $headerPhoto }}" alt="">
                                @else
                                    <span>{{ $headerUser?->initials() }}</span>
                                @endif
                            </span>
                            <span class="hidden min-w-0 text-left sm:block">
                                <span class="block truncate text-sm font-medium">{{ $headerUser?->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $headerUser?->email }}</span>
                            </span>
                            <span class="erp-profile-caret" aria-hidden="true">▾</span>
                        </button>
                        <div id="erp-profile-dropdown" class="erp-profile-dropdown" hidden>
                            <a class="erp-profile-item" href="{{ route('profile') }}">My Profile</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="erp-profile-item" type="submit">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 pb-24 lg:px-8">
                @if (session('success'))
                    <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif
                @if (session('generated_password'))
                    <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        New student password: <span id="generated-password">{{ session('generated_password') }}</span>
                        <button class="erp-btn-secondary ml-2" type="button" onclick="navigator.clipboard.writeText(document.getElementById('generated-password').textContent)">Copy password</button>
                        <p class="mt-1">Share this temporary password securely with the student. It will not be shown again.</p>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
            @stack('scripts')
        </div>
    </div>

    <div id="erp-mobile-drawer" class="erp-mobile-drawer lg:hidden" hidden>
        <div class="erp-mobile-drawer-backdrop" data-mobile-nav-close></div>
        <aside class="erp-mobile-drawer-panel">
            <div class="flex items-start justify-between border-b border-white/10 px-5 py-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.25em] text-blue-300">School ERP</p>
                    <p class="mt-1 font-semibold text-white">{{ $schoolSetting->school_name ?? config('app.name') }}</p>
                </div>
                <button type="button" class="erp-mobile-close" data-mobile-nav-close aria-label="Close menu">×</button>
            </div>
            <x-sidebar mobile />
        </aside>
    </div>

    <div id="erp-confirm-modal" class="erp-modal" hidden>
        <div class="erp-modal-card">
            <h3 class="text-lg font-semibold">Please confirm</h3>
            <p id="erp-confirm-text" class="mt-2 text-sm text-slate-600"></p>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" class="erp-btn-secondary" id="erp-confirm-cancel">Cancel</button>
                <button type="button" class="erp-btn" id="erp-confirm-ok">Confirm</button>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/erp.js') }}"></script>
    @if (auth()->user()->hasPermission('ai.assistant'))
        @include('ai.partials.assistant-widget')
    @endif
</body>
</html>
