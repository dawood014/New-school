<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ $schoolSetting->school_name ?? config('app.name') }}</title>
    @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
    @endif
</head>
<body class="min-h-screen bg-slate-950 text-white">
    <div class="mx-auto grid min-h-screen max-w-6xl items-center gap-10 px-6 py-10 lg:grid-cols-2">
        <div>
            <p class="text-sm uppercase tracking-[0.3em] text-blue-300">School ERP</p>
            <h1 class="mt-4 text-4xl font-semibold leading-tight">{{ $schoolSetting->school_name ?? 'School ERP Academy' }}</h1>
            <p class="mt-4 max-w-md text-slate-300">Secure access for administrators, teachers, students, and parents. Manage admissions, attendance, fees, examinations, and academic records from one system.</p>
        </div>
        <div class="rounded-3xl bg-white p-8 text-slate-900 shadow-2xl">
            <h2 class="text-2xl font-semibold">Sign in</h2>
            <p class="mt-1 text-sm text-slate-500">Use your school account to continue.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Email</label>
                    <input class="erp-input" type="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Password</label>
                    <input class="erp-input" type="password" name="password" required>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>
                <button class="erp-btn w-full" type="submit">Sign in</button>
            </form>
            <p class="mt-4 text-center text-sm text-slate-500">
                Applying for admission?
                <a class="text-blue-600" href="{{ route('admissions.apply') }}">Submit an application</a>
            </p>
        </div>
    </div>
</body>
</html>
