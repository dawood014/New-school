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
        private EasyPaisaGateway $easypaisa,
        private FeeService $fees,
    ) {
    }

    public function jazzcashConfigured(): bool
    {
        return $this->jazzcash->configured();
    }

    public function easypaisaConfigured(): bool
    {
        return $this->easypaisa->configured();
    }

    public function start(FeeInvoice $invoice, float $amount, string $gateway = 'jazzcash'): PaymentTransaction
    {
        if ($amount <= 0 || $amount - $invoice->balance() > 0.009) {
            throw new InvalidArgumentException('Payment amount must be greater than zero and cannot exceed the remaining balance.');
        }

        if (! in_array($gateway, ['jazzcash', 'easypaisa'], true)) {
            throw new InvalidArgumentException('The selected gateway is not available.');
        }

        if ($gateway === 'jazzcash' && ! $this->jazzcash->configured()) {
            throw new InvalidArgumentException('JazzCash is awaiting configuration. Add JAZZCASH_MERCHANT_ID, JAZZCASH_PASSWORD, and JAZZCASH_INTEGRITY_SALT.');
        }

        if ($gateway === 'easypaisa' && ! $this->easypaisa->configured()) {
            throw new InvalidArgumentException('EasyPaisa is awaiting configuration. Add EASYPAISA_STORE_ID and EASYPAISA_HASH_KEY.');
        }

        $prefix = $gateway === 'easypaisa' ? 'EP' : 'JC';

        return PaymentTransaction::query()->create([
            'fee_invoice_id' => $invoice->id,
            'initiated_by' => auth()->id(),
            'gateway' => $gateway,
            'merchant_reference' => $prefix.now()->format('YmdHis').Str::upper(Str::random(6)),
            'amount' => $amount,
            'currency' => 'PKR',
            'status' => 'pending',
        ]);
    }

    public function checkout(PaymentTransaction $transaction): array
    {
        if ($transaction->gateway === 'easypaisa') {
            return [
                'url' => $this->easypaisa->checkoutUrl(),
                'fields' => $this->easypaisa->checkoutFields(
                    $transaction->merchant_reference,
                    (float) $transaction->amount,
                    route('payments.easypaisa.return')
                ),
            ];
        }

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

        return $this->markPaid($transaction, $payload, $payload['pp_RetreivalReferenceNo'] ?? $payload['pp_TxnRefNo'] ?? null, 'jazzcash');
    }

    public function handleEasyPaisaResponse(array $payload): PaymentTransaction
    {
        $reference = $payload['orderRefNum'] ?? $payload['orderRefNumber'] ?? null;
        $transaction = PaymentTransaction::query()->where('merchant_reference', $reference)->first();
        if (! $transaction) {
            throw new InvalidArgumentException('Unknown payment reference.');
        }

        if ($transaction->status === 'paid') {
            return $transaction;
        }

        if (! $this->easypaisa->verify($payload)) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => 'Gateway response could not be verified.',
                'gateway_payload' => $this->safePayload($payload),
            ]);

            throw new InvalidArgumentException('Payment could not be verified.');
        }

        $gatewayAmount = (float) ($payload['amount'] ?? $payload['transactionAmount'] ?? 0);
        if ($gatewayAmount > 0 && abs($gatewayAmount - (float) $transaction->amount) > 0.009) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => 'Gateway amount did not match the invoice payment.',
                'gateway_payload' => $this->safePayload($payload),
            ]);

            throw new InvalidArgumentException('Payment amount mismatch.');
        }

        if (! $this->easypaisa->successful($payload)) {
            $transaction->update([
                'status' => 'failed',
                'failure_reason' => $payload['responseDesc'] ?? $payload['status'] ?? 'Gateway declined the payment.',
                'gateway_payload' => $this->safePayload($payload),
                'gateway_reference' => $payload['transactionId'] ?? $payload['transactionRefNumber'] ?? null,
            ]);

            return $transaction->fresh();
        }

        return $this->markPaid($transaction, $payload, $payload['transactionId'] ?? $payload['transactionRefNumber'] ?? null, 'easypaisa');
    }

    private function markPaid(PaymentTransaction $transaction, array $payload, ?string $gatewayReference, string $method): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $payload, $gatewayReference, $method) {
            $transaction = PaymentTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->status === 'paid') {
                return $transaction;
            }

            $invoice = FeeInvoice::query()->lockForUpdate()->findOrFail($transaction->fee_invoice_id);
            $payment = $this->fees->recordPayment(
                $invoice,
                (float) $transaction->amount,
                $method,
                'Verified '.ucfirst($method).' payment '.$transaction->merchant_reference
            );

            $transaction->update([
                'status' => 'paid',
                'verified_at' => now(),
                'gateway_reference' => $gatewayReference,
                'gateway_payload' => $this->safePayload($payload),
                'fee_payment_id' => $payment->id,
            ]);

            return $transaction->fresh();
        });
    }

    private function safePayload(array $payload): array
    {
        unset($payload['pp_Password'], $payload['pp_SecureHash'], $payload['merchantHashedReq'], $payload['merchantHashedResp']);

        return $payload;
    }
}
