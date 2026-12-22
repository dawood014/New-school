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
        <aside class="hidden w-72 shrink-0 bg-slate-950 text-slate-200 lg:flex lg:flex-col">
            <div class="border-b border-white/10 px-6 py-5">
                <p class="text-xs uppercase tracking-[0.25em] text-blue-300">School ERP</p>
                <h1 class="mt-2 text-lg font-semibold text-white">{{ $schoolSetting->school_name ?? config('app.name') }}</h1>
                <p class="mt-1 text-xs text-slate-400">{{ auth()->user()->role?->name }}</p>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
                @php
                    $links = [
                        ['dashboard', 'Dashboard', 'dashboard.view'],
                        ['students.index', 'Students', 'students.view'],
                        ['teachers.index', 'Teachers', 'teachers.view'],
                        ['parents.index', 'Parents', 'parents.view'],
                        ['classes.index', 'Classes & Sections', 'classes.manage'],
                        ['subjects.index', 'Subjects', 'subjects.manage'],
                        ['sessions.index', 'Academic Sessions', 'sessions.manage'],
                        ['attendance.index', 'Student Attendance', 'attendance.view'],
                        ['staff-attendance.index', 'Teacher Attendance', 'attendance.manage'],
                        ['exams.index', 'Examinations', 'exams.view'],
                        ['fees.index', 'Fees', 'fees.view'],
                        ['timetable.index', 'Timetable', 'timetable.view'],
                        ['homework.index', 'Homework', 'homework.view'],
                        ['notices.index', 'Notices', 'notices.view'],
                        ['reports.index', 'Reports', 'reports.view'],
                        ['users.index', 'Users & Roles', 'users.manage'],
                        ['imports.history', 'Import History', 'imports.history'],
                    ];
                    $aiLinks = [
                        ['ai.analytics', 'AI Student Analytics', 'ai.analytics'],
                        ['ai.reports', 'AI Report Generator', 'ai.reports'],
                        ['ai.fees', 'AI Fee Intelligence', 'ai.fees'],
                        ['ai.whatsapp', 'WhatsApp AI Assistant', 'ai.whatsapp'],
                        ['ai.teacher', 'AI Teacher Assistant', 'ai.teacher'],
                        ['online-exams.index', 'Online Examinations', 'online_exams.manage'],
                        ['my-exams.index', 'My Online Exams', 'online_exams.take'],
                        ['ai.settings', 'AI Settings', 'ai.settings'],
                    ];
                @endphp
                @foreach ($links as [$route, $label, $permission])
                    @if (auth()->user()->hasPermission($permission))
                        <a href="{{ route($route) }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs(str_replace('.index', '', $route).'*') || request()->routeIs($route) ? 'bg-blue-600 text-white' : 'hover:bg-white/10' }}">{{ $label }}</a>
                    @endif
                @endforeach

                <div class="px-3 pt-4 text-xs uppercase tracking-wide text-slate-500">AI suite</div>
                @foreach ($aiLinks as [$route, $label, $permission])
                    @if (auth()->user()->hasPermission($permission) && ($route !== 'my-exams.index' || auth()->user()->hasRole('student')))
                        <a href="{{ route($route) }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs(str_replace('.index', '', $route).'*') || request()->routeIs($route) ? 'bg-blue-600 text-white' : 'hover:bg-white/10' }}">{{ $label }}</a>
                    @endif
                @endforeach
                @if (auth()->user()->hasRole('student') && ($aiSettingsEnabled = \App\Models\AiSetting::query()->value('student_learning_enabled')))
                    <a href="{{ route('ai.learning') }}" class="block rounded-xl px-3 py-2 hover:bg-white/10">AI Learning Help</a>
                @endif

                @if (auth()->user()->hasRole(['student', 'parent', 'teacher']))
                    <div class="px-3 pt-4 text-xs uppercase tracking-wide text-slate-500">Portal</div>
                    <a href="{{ route('portal.profile') }}" class="block rounded-xl px-3 py-2 hover:bg-white/10">My Profile</a>
                    <a href="{{ route('portal.attendance') }}" class="block rounded-xl px-3 py-2 hover:bg-white/10">My Attendance</a>
                    <a href="{{ route('portal.results') }}" class="block rounded-xl px-3 py-2 hover:bg-white/10">My Results</a>
                    @if (auth()->user()->hasRole('parent'))
                        <a href="{{ route('portal.fees') }}" class="block rounded-xl px-3 py-2 hover:bg-white/10">Fee Records</a>
                    @endif
                @endif
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-slate-200 bg-white px-4 py-4 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        @if (\App\Support\Navigation::shouldShowBack())
                            <div class="mb-3">
                                <x-back-button />
                            </div>
                        @endif
                        <x-breadcrumbs :current="trim($__env->yieldContent('title', 'Dashboard'))" />
                        <p class="mt-2 text-xs uppercase tracking-wide text-slate-400">@yield('eyebrow', 'School administration')</p>
                        <h2 class="text-xl font-semibold">@yield('title', 'Dashboard')</h2>
                        <details class="mt-3 lg:hidden">
                            <summary class="cursor-pointer text-sm font-medium text-blue-600">Menu</summary>
                            <div class="mt-2 grid gap-1 text-sm">
                                @foreach ($links as [$route, $label, $permission])
                                    @if (auth()->user()->hasPermission($permission))
                                        <a href="{{ route($route) }}" class="rounded-lg px-2 py-1 hover:bg-slate-100">{{ $label }}</a>
                                    @endif
                                @endforeach
                                @foreach ($aiLinks as [$route, $label, $permission])
                                    @if (auth()->user()->hasPermission($permission) && ($route !== 'my-exams.index' || auth()->user()->hasRole('student')))
                                        <a href="{{ route($route) }}" class="rounded-lg px-2 py-1 hover:bg-slate-100">{{ $label }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                    </div>
                    <div class="flex items-center gap-3 self-start">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="erp-btn-secondary" type="submit">Logout</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 pb-24 lg:px-8">
                @if (session('success'))
                    <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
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
