<?php

namespace App\Services\AI;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeReminder;
use Illuminate\Support\Collection;

class FeePredictionService
{
    public function __construct(private OpenAIService $openai)
    {
    }

    public function dashboard(): array
    {
        $expected = (float) FeeInvoice::query()->sum('total_amount');
        $collected = (float) FeeInvoice::query()->sum('paid_amount');
        $outstanding = $expected - $collected;
        $overdue = $this->overdueInvoices();
        $monthly = FeePayment::query()
            ->orderBy('payment_date')
            ->get()
            ->groupBy(fn (FeePayment $payment) => optional($payment->payment_date)->format('Y-m'))
            ->map(fn ($rows) => $rows->sum('amount'));

        $history = $monthly->map(fn ($total) => (float) $total)->values();
        $estimate = $history->count() ? round($history->avg(), 2) : 0;
        $currentMonth = (float) ($monthly[now()->format('Y-m')] ?? 0);

        $insights = [
            'Expected fees and collected fees are actual invoice totals.',
            $history->count()
                ? 'Estimated monthly collection is the average of recorded monthly payments: '.$estimate.'. This is an estimate, not an actual figure.'
                : 'There is not enough payment history to estimate monthly collection.',
        ];

        if ($this->openai->isConfigured() && $history->isNotEmpty()) {
            try {
                $ai = $this->openai->chat([
                    ['role' => 'system', 'content' => 'Explain fee collection using only the provided numbers. Label estimates clearly. Return JSON with insights array.'],
                    ['role' => 'user', 'content' => json_encode(compact('expected', 'collected', 'outstanding', 'estimate', 'currentMonth'))],
                ], 'fee_insights', auth()->id(), true);
                if (! empty($ai['json']['insights'])) {
                    $insights = $ai['json']['insights'];
                }
            } catch (\Throwable) {
                $insights[] = 'Additional insights are unavailable. The dashboard still shows actual invoice and payment totals.';
            }
        }

        return [
            'expected' => $expected,
            'collected' => $collected,
            'outstanding' => $outstanding,
            'collection_percent' => $expected > 0 ? round(($collected / $expected) * 100, 2) : 0,
            'overdue' => $overdue,
            'partial' => FeeInvoice::query()->with('student')->where('status', 'partial')->get(),
            'unpaid' => FeeInvoice::query()->with('student')->where('status', 'unpaid')->get(),
            'monthly' => $monthly,
            'estimated_monthly_collection' => $estimate,
            'current_month_collection' => $currentMonth,
            'estimate_note' => 'Estimated monthly collection is calculated from historical payments and is not an actual collection figure.',
            'insights' => $insights,
        ];
    }

    public function overdueInvoices(): Collection
    {
        return FeeInvoice::query()
            ->with(['student.parentGuardian'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get();
    }

    public function createReminder(FeeInvoice $invoice): FeeReminder
    {
        $balance = $invoice->balance();
        $message = 'Fee reminder for '.$invoice->student?->fullName().': invoice '.$invoice->invoice_no
            .' has an outstanding balance of '.number_format($balance, 2)
            .' and was due on '.$invoice->due_date?->format('d M Y').'.';

        return FeeReminder::query()->create([
            'fee_invoice_id' => $invoice->id,
            'parent_guardian_id' => $invoice->student?->parent_guardian_id,
            'message' => $message,
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);
    }
}
