<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access denied · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/erp.css') }}">
</head>
<body class="min-h-screen bg-slate-100">
    <div class="mx-auto flex min-h-screen max-w-lg items-center px-4">
        <div class="erp-card w-full p-8 text-center">
            <p class="text-sm uppercase tracking-wide text-slate-400">Access denied</p>
            <h1 class="mt-2 text-2xl font-semibold">You cannot open this page</h1>
            <p class="mt-3 text-sm text-slate-600">Your account does not have permission for this module. Return to the dashboard or ask an administrator if you need access.</p>
            <a class="erp-btn mt-6" href="{{ auth()->check() ? route('dashboard') : route('login') }}">Go back</a>
        </div>
    </div>
</body>
</html>
