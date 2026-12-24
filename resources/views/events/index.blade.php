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
        <div class="flex items-center gap-2 text-sm">
            <a class="erp-btn-secondary" href="{{ route('events.index', ['view' => $view, 'date' => $previous->toDateString(), 'type' => request('type'), 'search' => request('search')]) }}">Previous</a>
            <p class="text-slate-500">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
            <a class="erp-btn-secondary" href="{{ route('events.index', ['view' => $view, 'date' => $next->toDateString(), 'type' => request('type'), 'search' => request('search')]) }}">Next</a>
        </div>
    </div>

    @if (auth()->user()->hasPermission('events.manage'))
        <form method="POST" action="{{ route('events.store') }}" class="erp-card mb-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <input type="hidden" name="view" value="{{ $view }}">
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

    @if ($view === 'month')
        @php
            $cursor = $from->copy()->startOfWeek();
            $endGrid = $to->copy()->endOfWeek();
        @endphp
        <div class="erp-card overflow-hidden">
            <div class="grid grid-cols-7 border-b bg-slate-50 text-center text-xs font-semibold uppercase text-slate-500">
                @foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $label)
                    <div class="px-2 py-2">{{ $label }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @while ($cursor <= $endGrid)
                    @php $dayEvents = $events->filter(fn ($event) => $event->starts_at->lte($cursor->copy()->endOfDay()) && $event->ends_at->gte($cursor->copy()->startOfDay())); @endphp
                    <div class="min-h-28 border-b border-r p-2 {{ $cursor->month === $date->month ? '' : 'bg-slate-50 text-slate-400' }}">
                        <p class="text-xs font-semibold">{{ $cursor->day }}</p>
                        @foreach ($dayEvents as $event)
                            <p class="mt-1 truncate rounded bg-blue-50 px-1 text-xs text-blue-700">{{ $event->title }}</p>
                        @endforeach
                    </div>
                    @php $cursor->addDay(); @endphp
                @endwhile
            </div>
        </div>
    @elseif ($view === 'week')
        <div class="grid gap-3 md:grid-cols-7">
            @for ($day = $from->copy(); $day <= $to; $day->addDay())
                @php $dayEvents = $events->filter(fn ($event) => $event->starts_at->lte($day->copy()->endOfDay()) && $event->ends_at->gte($day->copy()->startOfDay())); @endphp
                <div class="erp-card p-3">
                    <p class="text-sm font-semibold">{{ $day->format('D d M') }}</p>
                    <div class="mt-2 space-y-2 text-xs">
                        @forelse ($dayEvents as $event)
                            <p class="rounded bg-slate-50 px-2 py-1">{{ $event->starts_at->format('H:i') }} · {{ $event->title }}</p>
                        @empty
                            <p class="text-slate-400">No events</p>
                        @endforelse
                    </div>
                </div>
            @endfor
        </div>
    @else
        <div class="erp-card p-5">
            <h3 class="font-semibold">{{ $date->format('l, d M Y') }}</h3>
            <div class="mt-3 space-y-2">
                @forelse ($events as $event)
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="font-medium">{{ $event->title }}</p>
                        <p class="text-sm text-slate-500">{{ $event->starts_at->format('H:i') }} – {{ $event->ends_at->format('H:i') }} · {{ $event->location ?: 'No location' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No events on this day.</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Event</th><th>Type</th><th>When</th><th>Location</th><th></th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->title }}</td>
                    <td>{{ ucfirst($event->type) }}</td>
                    <td>{{ $event->starts_at->format('d M Y H:i') }} – {{ $event->ends_at->format('d M Y H:i') }}</td>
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
