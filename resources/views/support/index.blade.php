@extends('layouts.app')
@section('title', 'Support')
@section('content')
    <form method="POST" action="{{ route('support.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-2">
        @csrf
        <h3 class="md:col-span-2 font-semibold">Create support ticket</h3>
        <input class="erp-input" name="category" value="general" required>
        <select class="erp-input" name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select>
        <input class="erp-input md:col-span-2" name="subject" required>
        <textarea class="erp-input md:col-span-2" name="body" required></textarea>
        <button class="erp-btn md:col-span-2">Submit ticket</button>
    </form>
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Subject</th><th>Priority</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td>{{ $ticket->subject }}</td>
                    <td>{{ ucfirst($ticket->priority) }}</td>
                    <td>{{ ucfirst($ticket->status) }}</td>
                    <td>
                        <form method="POST" action="{{ route('support.reply', $ticket) }}" class="flex gap-2">@csrf<input class="erp-input" name="body" placeholder="Reply" required><button class="erp-btn-secondary">Reply</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No support tickets.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection
