@extends('layouts.app')
@section('title', 'WhatsApp Assistant')
@section('content')
    <div class="mb-4 rounded-xl px-4 py-3 text-sm {{ $configured ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
        @if (! $configured)
            WhatsApp is not configured. Add the phone number ID and access token below, or set WHATSAPP_PHONE_NUMBER_ID and WHATSAPP_ACCESS_TOKEN in the environment file. Tokens are never shown after saving.
        @elseif (! $settings->is_enabled)
            WhatsApp Cloud API credentials are stored, but sending is disabled. Enable sending to deliver approved messages.
        @else
            WhatsApp Cloud API is configured and sending is enabled.
        @endif
    </div>

    <form method="POST" action="{{ route('ai.whatsapp.settings') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-2">
        @csrf
        <input class="erp-input" name="phone_number_id" value="{{ $settings->phone_number_id }}" placeholder="Phone Number ID">
        <input class="erp-input" name="business_account_id" value="{{ $settings->business_account_id }}" placeholder="Business Account ID">
        <input class="erp-input" type="password" name="access_token" placeholder="Access token (leave blank to keep current)">
        <input class="erp-input" name="webhook_verify_token" value="{{ $settings->webhook_verify_token }}" placeholder="Webhook verify token">
        <input class="erp-input" name="template_attendance" value="{{ $settings->templates['attendance'] ?? 'attendance_absent' }}" placeholder="Attendance template">
        <input class="erp-input" name="template_fee" value="{{ $settings->templates['fee'] ?? 'fee_reminder' }}" placeholder="Fee template">
        <input class="erp-input" name="template_result" value="{{ $settings->templates['result'] ?? 'result_published' }}" placeholder="Result template">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_enabled" value="1" @checked($settings->is_enabled)> Enable sending</label>
        <button class="erp-btn md:col-span-2">Save WhatsApp settings</button>
    </form>

    <div class="mb-6 grid gap-4 xl:grid-cols-3">
        <form method="POST" action="{{ route('ai.whatsapp.ask') }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">School information assistant</h3>
            <p class="text-sm text-slate-500">Answers use school information only. Private student records are not shared.</p>
            <textarea class="erp-input min-h-24" name="question" required placeholder="Admissions, timings, fee process, exam schedule"></textarea>
            <button class="erp-btn">Ask</button>
        </form>
        <form method="POST" action="{{ route('ai.whatsapp.attendance') }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Queue attendance summaries</h3>
            <select class="erp-input" name="class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="date" value="{{ now()->toDateString() }}">
            <button class="erp-btn">Queue for approval</button>
        </form>
        <form method="POST" action="{{ route('ai.whatsapp.results') }}" class="erp-card space-y-3 p-5">
            @csrf
            <h3 class="font-semibold">Queue published result summaries</h3>
            <p class="text-sm text-slate-500">Parents are directed to the portal for detailed marks. Messages stay pending until approved.</p>
            <button class="erp-btn">Queue result summaries</button>
        </form>
    </div>

    <div class="erp-card overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Message history</div>
        <table class="erp-table">
            <thead><tr><th>To</th><th>Category</th><th>Body</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($messages as $message)
                <tr>
                    <td>{{ $message->recipient_name ?: $message->to_phone }}</td>
                    <td>{{ $message->category }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($message->body, 80) }}</td>
                    <td>{{ $message->status }}@if($message->error)<div class="text-xs text-red-600">{{ $message->error }}</div>@endif</td>
                    <td>
                        @if ($message->status === 'pending_approval')
                            <form method="POST" action="{{ route('ai.whatsapp.approve', $message) }}">@csrf<button class="text-blue-600">Approve & send</button></form>
                        @elseif (in_array($message->status, ['failed', 'approved'], true))
                            <form method="POST" action="{{ route('ai.whatsapp.retry', $message) }}">@csrf<button class="text-blue-600">Retry send</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No WhatsApp messages yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $messages->links() }}</div>
    </div>
@endsection
