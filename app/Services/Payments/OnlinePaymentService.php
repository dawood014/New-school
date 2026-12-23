<?php

namespace App\Services\Payments;

use App\Models\FeeInvoice;
use App\Models\PaymentTransaction;
use App\Services\FeeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OnlinePaymentService
{
    public function __construct(
        private JazzCashGateway $jazzcash,
        private FeeService $fees,
    ) {
    }

    public function jazzcashConfigured(): bool
    {
        return $this->jazzcash->configured();
    }

    public function start(FeeInvoice $invoice, float $amount, string $gateway = 'jazzcash'): PaymentTransaction
    {
        if ($amount <= 0 || $amount - $invoice->balance() > 0.009) {
            throw new InvalidArgumentException('Payment amount must be greater than zero and cannot exceed the remaining balance.');
        }

        if ($gateway !== 'jazzcash') {
            throw new InvalidArgumentException('The selected gateway is not available.');
        }

        if (! $this->jazzcash->configured()) {
            throw new InvalidArgumentException('JazzCash is awaiting configuration. Add JAZZCASH_MERCHANT_ID, JAZZCASH_PASSWORD, and JAZZCASH_INTEGRITY_SALT.');
        }

        return PaymentTransaction::query()->create([
            'fee_invoice_id' => $invoice->id,
            'initiated_by' => auth()->id(),
            'gateway' => 'jazzcash',
            'merchant_reference' => 'JC'.now()->format('YmdHis').Str::upper(Str::random(6)),
            'amount' => $amount,
            'currency' => 'PKR',
            'status' => 'pending',
        ]);
    }

    public function checkout(PaymentTransaction $transaction): array
    {
        return [
            'url' => $this->jazzcash->checkoutUrl(),
            'fields' => $this->jazzcash->checkoutFields(
                $transaction->merchant_reference,
                (float) $transaction->amount,
                'School fee '.$transaction->invoice?->invoice_no,
                route('payments.jazzcash.return')
            ),
        ];
    }

    public function handleGatewayResponse(array $payload): PaymentTransaction
    {
        $reference = $payload['pp_TxnRefNo'] ?? null;
        $transaction = PaymentTransaction::query()->where('merchant_reference', $reference)->first();
        if (! $transaction) {
            throw new InvalidArgumentException('Unknown payment reference.');
        }

        if ($transaction->status === 'paid') {
            return $transaction;
        }

        if (! $this->jazzcash->verify($payload)) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => 'Gateway response could not be verified.',
                'gateway_payload' => $this->safePayload($payload),
            ]);

            throw new InvalidArgumentException('Payment could not be verified.');
        }

        $gatewayAmount = ((float) ($payload['pp_Amount'] ?? 0)) / 100;
        if (abs($gatewayAmount - (float) $transaction->amount) > 0.009) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => 'Gateway amount did not match the invoice payment.',
                'gateway_payload' => $this->safePayload($payload),
            ]);

            throw new InvalidArgumentException('Payment amount mismatch.');
        }

        if (! $this->jazzcash->successful($payload)) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => $payload['pp_ResponseMessage'] ?? 'Gateway declined the payment.',
                'gateway_payload' => $this->safePayload($payload),
                'gateway_reference' => $payload['pp_RetreivalReferenceNo'] ?? $payload['pp_TxnRefNo'] ?? null,
            ]);

            return $transaction->fresh();
        }

        return DB::transaction(function () use ($transaction, $payload) {
            $transaction = PaymentTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->status === 'paid') {
                return $transaction;
            }

            $invoice = FeeInvoice::query()->lockForUpdate()->findOrFail($transaction->fee_invoice_id);
            $payment = $this->fees->recordPayment(
                $invoice,
                (float) $transaction->amount,
                'jazzcash',
                'Verified JazzCash payment '.$transaction->merchant_reference
            );

            $transaction->update([
                'status' => 'paid',
                'verified_at' => now(),
                'gateway_reference' => $payload['pp_RetreivalReferenceNo'] ?? $payload['pp_TxnRefNo'] ?? null,
                'gateway_payload' => $this->safePayload($payload),
                'fee_payment_id' => $payment->id,
            ]);

            return $transaction->fresh();
        });
    }

    private function safePayload(array $payload): array
    {
        unset($payload['pp_Password'], $payload['pp_SecureHash']);

        return $payload;
    }
}
