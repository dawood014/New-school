@extends('layouts.app')
@section('title', 'Events & Calendar')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search events">
            <select class="erp-input w-40" name="view">
                <option value="month" @selected($view === 'month')>Monthly</option>
                <option value="week" @selected($view === 'week')>Weekly</option>
                <option value="day" @selected($view === 'day')>Daily</option>
            </select>
            <input class="erp-input" type="date" name="date" value="{{ $date->toDateString() }}">
            <select class="erp-input w-40" name="type">
                <option value="">All types</option>
                @foreach (['academic','holiday','exam','meeting','sports','activity'] as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <p class="text-sm text-slate-500">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
    </div>

    @if (auth()->user()->hasPermission('events.manage'))
        <form method="POST" action="{{ route('events.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Add event</h3>
            <input class="erp-input" name="title" placeholder="Title" required>
            <select class="erp-input" name="type">
                @foreach (['academic','holiday','exam','meeting','sports','activity'] as $type)
                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <input class="erp-input" type="datetime-local" name="starts_at" required>
            <input class="erp-input" type="datetime-local" name="ends_at" required>
            <input class="erp-input" name="location" placeholder="Location">
            <textarea class="erp-input" name="description" placeholder="Description"></textarea>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_registration" value="1"> Requires registration</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify" value="1"> Publish notice</label>
            <button class="erp-btn md:col-span-2" type="submit">Save event</button>
        </form>
    @endif

    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Event</th><th>Type</th><th>When</th><th>Location</th><th></th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->title }}</td>
                    <td>{{ ucfirst($event->type) }}</td>
                    <td>{{ $event->starts_at->format('d M Y H:i') }} – {{ $event->ends_at->format('H:i') }}</td>
                    <td>{{ $event->location ?: '—' }}</td>
                    <td class="text-right">
                        @if ($event->requires_registration)
                            <form method="POST" action="{{ route('events.register', $event) }}">@csrf<button class="erp-btn-secondary">Register</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No events in this view.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
