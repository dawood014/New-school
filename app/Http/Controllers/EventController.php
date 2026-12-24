<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\SchoolEvent;
use App\Models\SchoolEventRegistration;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $view = $request->input('view', 'month');
        $date = Carbon::parse($request->input('date', now()->toDateString()));

        [$from, $to] = match ($view) {
            'day' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
        };

        $events = SchoolEvent::query()
            ->withCount('registrations')
            ->where('starts_at', '<=', $to)
            ->where('ends_at', '>=', $from)
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->orderBy('starts_at')
            ->get();

        $previous = match ($view) {
            'day' => $date->copy()->subDay(),
            'week' => $date->copy()->subWeek(),
            default => $date->copy()->subMonth(),
        };
        $next = match ($view) {
            'day' => $date->copy()->addDay(),
            'week' => $date->copy()->addWeek(),
            default => $date->copy()->addMonth(),
        };

        return view('events.index', compact('events', 'view', 'date', 'from', 'to', 'previous', 'next'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('events.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:academic,holiday,exam,meeting,sports,activity'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'requires_registration' => ['nullable', 'boolean'],
            'notify' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['location'])) {
            $conflict = SchoolEvent::query()
                ->where('location', $data['location'])
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->exists();
            if ($conflict) {
                return back()->with('error', 'Another event already uses this location during the selected time.');
            }
        }

        $event = SchoolEvent::query()->create($data + [
            'requires_registration' => $request->boolean('requires_registration'),
            'notify' => $request->boolean('notify'),
            'created_by' => $request->user()->id,
        ]);

        if ($event->notify) {
            Notice::query()->create([
                'title' => 'Event: '.$event->title,
                'body' => $event->description ?: $event->title.' is scheduled for '.$event->starts_at->format('d M Y H:i').'.',
                'audience' => 'all',
                'is_published' => true,
                'published_at' => now(),
                'created_by' => $request->user()->id,
            ]);
        }

        return redirect()->route('events.index', [
            'view' => $request->input('view', 'month'),
            'date' => $event->starts_at->toDateString(),
        ])->with('success', 'Event saved.');
    }

    public function register(Request $request, SchoolEvent $event): RedirectResponse
    {
        abort_unless($event->requires_registration, 422);
        SchoolEventRegistration::query()->firstOrCreate([
            'school_event_id' => $event->id,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'You are registered for this event.');
    }
}
