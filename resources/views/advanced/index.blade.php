@extends('layouts.app')
@section('title', 'Advanced operations')
@section('content')
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('advanced.branches.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Branch</h3>
            <input class="erp-input" name="name" placeholder="Branch name" required>
            <input class="erp-input" name="code" placeholder="Code" required>
            <input class="erp-input" name="phone" placeholder="Phone">
            <input class="erp-input" name="address" placeholder="Address">
            <button class="erp-btn">Save branch</button>
        </form>
        <form method="POST" action="{{ route('advanced.branches.assign') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Assign student to branch</h3>
            <select class="erp-input" name="student_id" required>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
            <select class="erp-input" name="branch_id" required>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select>
            <button class="erp-btn">Assign</button>
        </form>
        <form method="POST" action="{{ route('advanced.qr.issue') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Issue student QR</h3>
            <select class="erp-input" name="student_id" required>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
            <button class="erp-btn">Issue token</button>
        </form>
        <form method="POST" action="{{ route('advanced.qr.scan') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Scan QR attendance</h3>
            <input class="erp-input" name="token" placeholder="QR token" required>
            <input class="erp-input" type="date" name="attendance_date" value="{{ now()->toDateString() }}" required>
            <button class="erp-btn">Record attendance</button>
        </form>
        <form method="POST" action="{{ route('advanced.devices.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Biometric device</h3>
            <input class="erp-input" name="name" required>
            <input class="erp-input" name="device_code" required>
            <input class="erp-input" name="location" placeholder="Location">
            <button class="erp-btn">Register device</button>
        </form>
        <form method="POST" action="{{ route('advanced.sms.send') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">SMS</h3>
            @unless ($smsConfigured)
                <p class="text-sm text-amber-800">SMS is awaiting configuration. Set SMS_ENDPOINT and SMS_API_KEY. Messages are stored and not marked sent until the provider accepts them.</p>
            @endunless
            <input class="erp-input" name="to_phone" placeholder="Phone" required>
            <textarea class="erp-input" name="body" required></textarea>
            <button class="erp-btn">Queue SMS</button>
        </form>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Database backup</h3>
            <p class="mt-2 text-sm text-slate-500">Backups are stored privately and are not publicly accessible.</p>
            <form method="POST" action="{{ route('advanced.backup') }}" class="mt-3">@csrf<button class="erp-btn">Create backup</button></form>
            <ul class="mt-3 space-y-1 text-sm">
                @forelse ($backups as $backup)
                    <li><a class="text-blue-600" href="{{ route('advanced.backup.download', $backup) }}">{{ $backup->filename }}</a> · {{ $backup->status }}</li>
                @empty
                    <li class="text-slate-500">No backups yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Mobile API</h3>
            <p class="mt-2 text-sm text-slate-500">POST /api/mobile/login with email and password. Use the returned bearer token for /api/mobile/me, /api/mobile/attendance, and /api/mobile/fees.</p>
        </div>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <h3 class="p-4 font-semibold">Audit log</h3>
        <table class="erp-table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th></tr></thead>
            <tbody>
            @forelse ($audits as $audit)
                <tr><td>{{ $audit->created_at }}</td><td>{{ $audit->user?->name ?: 'System' }}</td><td>{{ $audit->action }}</td><td>{{ $audit->description }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No audit records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
