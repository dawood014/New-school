@extends('layouts.app')
@section('title', 'Platform administration')
@section('content')
    <div class="grid gap-4 md:grid-cols-5">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Schools</p><p class="text-2xl font-semibold">{{ $stats['schools'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Active</p><p class="text-2xl font-semibold">{{ $stats['active'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Expired subscriptions</p><p class="text-2xl font-semibold">{{ $stats['expired'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Students</p><p class="text-2xl font-semibold">{{ $stats['students'] }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Teachers</p><p class="text-2xl font-semibold">{{ $stats['teachers'] }}</p></div>
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('platform.schools.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Register school</h3>
            <input class="erp-input" name="name" placeholder="School name" required>
            <input class="erp-input" name="email" placeholder="School email">
            <input class="erp-input" name="phone" placeholder="Phone">
            <input class="erp-input" name="address" placeholder="Address">
            <input class="erp-input" name="admin_name" placeholder="Administrator name" required>
            <input class="erp-input" name="admin_email" placeholder="Administrator email" required>
            <input class="erp-input" type="password" name="admin_password" placeholder="Administrator password" required>
            <select class="erp-input" name="subscription_plan_id" required>@foreach ($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach</select>
            <button class="erp-btn md:col-span-2">Create school</button>
        </form>
        <form method="POST" action="{{ route('platform.plans.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Subscription plan</h3>
            <input class="erp-input" name="name" required>
            <select class="erp-input" name="billing_cycle"><option value="monthly">Monthly</option><option value="yearly">Yearly</option><option value="custom">Custom</option></select>
            <input class="erp-input" type="number" step="0.01" name="price" value="0" required>
            <input class="erp-input" type="number" name="duration_days" value="30" required>
            <input class="erp-input" type="number" name="trial_days" value="14" required>
            <input class="erp-input" type="number" name="max_students" value="500" required>
            <input class="erp-input" type="number" name="max_teachers" value="50" required>
            <input class="erp-input" type="number" name="max_branches" value="1" required>
            <input class="erp-input" type="number" name="storage_limit_mb" value="1024" required>
            <button class="erp-btn md:col-span-2">Save plan</button>
        </form>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>School</th><th>Status</th><th>Plan</th><th>Ends</th><th></th></tr></thead>
            <tbody>
            @foreach ($schools as $school)
                <tr>
                    <td>{{ $school->name }}</td>
                    <td>{{ ucfirst($school->status) }}</td>
                    <td>{{ $school->currentSubscription?->plan?->name ?: '—' }}</td>
                    <td>{{ $school->currentSubscription?->ends_on?->format('d M Y') ?: '—' }}</td>
                    <td class="text-right">
                        @if ($school->currentSubscription)
                            <form method="POST" action="{{ route('platform.subscriptions.renew', $school->currentSubscription) }}">@csrf<button class="erp-btn-secondary">Renew</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
