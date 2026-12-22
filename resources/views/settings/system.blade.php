@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
    <div class="grid gap-4 md:grid-cols-2">
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">Application</p>
            <p class="mt-2 text-xl font-semibold">{{ config('app.name') }}</p>
        </div>
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">Current academic session</p>
            <p class="mt-2 text-xl font-semibold">{{ $session?->name ?? 'Not set' }}</p>
        </div>
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">School name</p>
            <p class="mt-2 text-xl font-semibold">{{ $settings->school_name }}</p>
        </div>
        <div class="erp-card p-5">
            <p class="text-sm text-slate-500">Logged-in role</p>
            <p class="mt-2 text-xl font-semibold">{{ auth()->user()->role?->name }}</p>
        </div>
    </div>
    <p class="mt-4 text-sm text-slate-500">These details come from the live school records. Use General Settings to update school information.</p>
@endsection
