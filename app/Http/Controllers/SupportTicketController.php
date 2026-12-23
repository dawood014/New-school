<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->when(! $request->user()->hasRole('super_admin'), fn ($q) => $q->where('school_id', $request->user()->school_id))
            ->latest()
            ->paginate(15);

        return view('support.index', compact('tickets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'priority' => ['required', 'in:low,medium,high'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        SupportTicket::query()->create($data + [
            'school_id' => $request->user()->school_id,
            'user_id' => $request->user()->id,
            'status' => 'open',
        ]);

        return back()->with('success', 'Support ticket created.');
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $ticket->school_id === $request->user()->school_id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        SupportTicketReply::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);
        if ($request->user()->hasRole('super_admin')) {
            $ticket->update(['status' => 'answered']);
        }

        return back()->with('success', 'Reply saved.');
    }
}
