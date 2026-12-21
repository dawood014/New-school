<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\FeeReminder;
use App\Services\AI\FeePredictionService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeeIntelligenceController extends Controller
{
    public function index(FeePredictionService $fees): View
    {
        $data = $fees->dashboard();
        $data['overdue_groups'] = [
            '1-7 days' => $data['overdue']->filter(fn ($invoice) => $invoice->due_date && $invoice->due_date->diffInDays(now()) <= 7),
            '8-30 days' => $data['overdue']->filter(fn ($invoice) => $invoice->due_date && $invoice->due_date->diffInDays(now()) > 7 && $invoice->due_date->diffInDays(now()) <= 30),
            'Over 30 days' => $data['overdue']->filter(fn ($invoice) => $invoice->due_date && $invoice->due_date->diffInDays(now()) > 30),
        ];

        return view('ai.fees', [
            'data' => $data,
            'reminders' => FeeReminder::query()->with('invoice.student')->latest()->limit(20)->get(),
        ]);
    }

    public function remind(FeeInvoice $invoice, FeePredictionService $fees, WhatsAppService $whatsapp): RedirectResponse
    {
        $reminder = $fees->createReminder($invoice->load('student.parentGuardian'));
        $phone = $invoice->student?->parentGuardian?->phone;

        if ($phone) {
            $whatsapp->queue([
                'to_phone' => $phone,
                'recipient_name' => $invoice->student?->parentGuardian?->fullName(),
                'category' => 'fee',
                'template' => 'fee_reminder',
                'body' => $reminder->message,
                'related_type' => FeeInvoice::class,
                'related_id' => $invoice->id,
            ]);
        }

        return back()->with('success', 'Fee reminder drafted for approval. Financial records were not changed.');
    }

    public function approveReminder(FeeReminder $reminder): RedirectResponse
    {
        $reminder->update(['status' => 'approved']);

        return back()->with('success', 'Reminder approved. Send it from the WhatsApp queue if a parent phone is available.');
    }
}
