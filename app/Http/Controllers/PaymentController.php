<?php

namespace App\Http\Controllers;

use App\Models\FeeInvoice;
use App\Models\PaymentRefund;
use App\Models\PaymentTransaction;
use App\Services\Payments\OnlinePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(private OnlinePaymentService $payments)
    {
    }

    public function index(Request $request): View
    {
        $transactions = PaymentTransaction::query()
            ->with(['invoice.student'])
            ->when($request->search, fn ($q, $s) => $q->where('merchant_reference', 'like', "%{$s}%")->orWhere('gateway_reference', 'like', "%{$s}%"))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('payments.index', [
            'transactions' => $transactions,
            'jazzcashConfigured' => $this->payments->jazzcashConfigured(),
            'easypaisaConfigured' => $this->payments->easypaisaConfigured(),
            'refunds' => PaymentRefund::query()->with('transaction')->latest()->limit(10)->get(),
        ]);
    }

    public function start(Request $request, FeeInvoice $invoice): View|RedirectResponse
    {
        $this->authorizeInvoice($invoice);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'gateway' => ['nullable', 'in:jazzcash,easypaisa'],
        ]);

        try {
            $transaction = $this->payments->start($invoice, (float) $data['amount'], $data['gateway'] ?? 'jazzcash');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $checkout = $this->payments->checkout($transaction);

        return view('payments.checkout', [
            'transaction' => $transaction,
            'checkoutUrl' => $checkout['url'],
            'fields' => $checkout['fields'],
        ]);
    }

    public function jazzcashReturn(Request $request): RedirectResponse
    {
        try {
            $transaction = $this->payments->handleGatewayResponse($request->all());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('login')->with('error', $e->getMessage());
        }

        if ($transaction->status === 'paid') {
            return redirect()->route('fees.show', $transaction->fee_invoice_id)->with('success', 'Payment verified. Receipt '.$transaction->payment?->receipt_no);
        }

        return redirect()->route('fees.show', $transaction->fee_invoice_id)->with('error', $transaction->failure_reason ?: 'Payment was not successful.');
    }

    public function easypaisaReturn(Request $request): RedirectResponse
    {
        try {
            $transaction = $this->payments->handleEasyPaisaResponse($request->all());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('login')->with('error', $e->getMessage());
        }

        if ($transaction->status === 'paid') {
            return redirect()->route('fees.show', $transaction->fee_invoice_id)->with('success', 'Payment verified. Receipt '.$transaction->payment?->receipt_no);
        }

        return redirect()->route('fees.show', $transaction->fee_invoice_id)->with('error', $transaction->failure_reason ?: 'Payment was not successful.');
    }

    public function refund(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if ($transaction->status !== 'paid') {
            return back()->with('error', 'Only verified payments can be refunded.');
        }

        PaymentRefund::query()->create([
            'payment_transaction_id' => $transaction->id,
            'amount' => $data['amount'],
            'reason' => $data['reason'],
            'status' => 'requested',
            'requested_by' => auth()->id(),
        ]);

        return back()->with('success', 'Refund request recorded. Gateway refund remains pending until the provider confirms it.');
    }

    private function authorizeInvoice(FeeInvoice $invoice): void
    {
        $user = auth()->user();
        if ($user->hasPermission('fees.view') || $user->hasPermission('fees.manage')) {
            if ($user->hasRole(['student', 'parent'])) {
                $ids = $user->student
                    ? collect([$user->student->id])
                    : ($user->parentGuardian?->students()->pluck('id') ?? collect());
                abort_unless($ids->contains($invoice->student_id), 403);
            }

            return;
        }

        abort(403);
    }
}
