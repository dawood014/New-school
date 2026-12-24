<?php

namespace App\Services\Payments;

class EasyPaisaGateway
{
    public function configured(): bool
    {
        return filled(config('services.easypaisa.store_id'))
            && filled(config('services.easypaisa.hash_key'));
    }

    public function checkoutUrl(): string
    {
        return config('services.easypaisa.sandbox', true)
            ? 'https://easypaystg.easypaisa.com.pk/easypay/Index.jsf'
            : 'https://easypay.easypaisa.com.pk/easypay/Index.jsf';
    }

    public function checkoutFields(string $reference, float $amount, string $returnUrl): array
    {
        $fields = [
            'amount' => number_format($amount, 2, '.', ''),
            'autoRedirect' => '1',
            'emailAddr' => '',
            'expiryDate' => now()->addDay()->format('Ymd His'),
            'merchantPaymentMethod' => '',
            'mobileNum' => '',
            'orderRefNum' => $reference,
            'paymentMethod' => 'InitialRequest',
            'postBackURL' => $returnUrl,
            'storeId' => (string) config('services.easypaisa.store_id'),
        ];
        $fields['merchantHashedReq'] = $this->hash($fields);

        return $fields;
    }

    public function hash(array $fields): string
    {
        $map = [
            'amount' => $fields['amount'] ?? '',
            'autoRedirect' => $fields['autoRedirect'] ?? '',
            'emailAddr' => $fields['emailAddr'] ?? '',
            'expiryDate' => $fields['expiryDate'] ?? '',
            'merchantPaymentMethod' => $fields['merchantPaymentMethod'] ?? '',
            'mobileNum' => $fields['mobileNum'] ?? '',
            'orderRefNum' => $fields['orderRefNum'] ?? ($fields['orderRefNumber'] ?? ''),
            'paymentMethod' => $fields['paymentMethod'] ?? '',
            'postBackURL' => $fields['postBackURL'] ?? '',
            'storeId' => $fields['storeId'] ?? '',
        ];

        $plain = collect($map)
            ->filter(fn ($value) => $value !== '' && $value !== null)
            ->map(fn ($value, $key) => $key.'='.$value)
            ->implode('&');

        $encrypted = openssl_encrypt($plain, 'AES-128-ECB', $this->normalizedKey(), OPENSSL_RAW_DATA);

        return base64_encode($encrypted ?: '');
    }

    public function verify(array $payload): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $received = (string) ($payload['merchantHashedReq'] ?? $payload['merchantHashedResp'] ?? '');
        if ($received === '') {
            return false;
        }

        return hash_equals($this->hash($payload), $received);
    }

    public function successful(array $payload): bool
    {
        $status = strtolower((string) ($payload['status'] ?? $payload['transactionStatus'] ?? $payload['responseCode'] ?? ''));

        return in_array($status, ['0000', 'paid', 'success', 'completed'], true);
    }

    private function normalizedKey(): string
    {
        $key = (string) config('services.easypaisa.hash_key');

        return str_pad(substr($key, 0, 16), 16, "\0");
    }
}
