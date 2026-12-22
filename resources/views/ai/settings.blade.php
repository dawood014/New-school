@extends('layouts.app')
@section('title', 'Advanced Settings')
@section('content')
    <div class="grid gap-4 md:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Assistant service</p><p class="mt-2 text-xl font-semibold">{{ $configured ? 'Configured' : 'Missing' }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Requests this month</p><p class="mt-2 text-xl font-semibold">{{ $okRequests }} / {{ $settings->monthly_request_limit }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Tokens this month</p><p class="mt-2 text-xl font-semibold">{{ number_format($tokens) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Estimated cost</p><p class="mt-2 text-xl font-semibold">{{ number_format($cost, 4) }}</p></div>
    </div>

    @unless ($configured)
        <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Add the assistant API key to the environment file. The key is never displayed in this interface.</p>
    @endunless

    <form method="POST" action="{{ route('ai.settings.update') }}" class="erp-card mt-6 grid gap-3 p-5 md:grid-cols-2">
        @csrf
        @method('PUT')
        <label class="text-sm">Model<input class="erp-input mt-1" name="model" value="{{ $settings->model }}"></label>
        <label class="text-sm">Monthly request limit<input class="erp-input mt-1" type="number" name="monthly_request_limit" value="{{ $settings->monthly_request_limit }}"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_enabled" value="1" @checked($settings->is_enabled)> Enable advanced assistance</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="student_learning_enabled" value="1" @checked($settings->student_learning_enabled)> Enable student learning assistance</label>
        <button class="erp-btn md:col-span-2">Save settings</button>
    </form>

    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Recent usage</div>
        <table class="erp-table">
            <thead><tr><th>Feature</th><th>User</th><th>Tokens</th><th>Cost</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->feature }}</td>
                    <td>{{ $log->user?->name }}</td>
                    <td>{{ $log->prompt_tokens + $log->completion_tokens }}</td>
                    <td>{{ $log->estimated_cost }}</td>
                    <td>{{ $log->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">No usage logged yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
