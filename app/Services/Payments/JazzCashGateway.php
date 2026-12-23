<?php

namespace App\Services\Payments;

class JazzCashGateway
{
    public function configured(): bool
    {
        return filled(config('services.jazzcash.merchant_id'))
            && filled(config('services.jazzcash.password'))
            && filled(config('services.jazzcash.integrity_salt'));
    }

    public function checkoutUrl(): string
    {
        return config('services.jazzcash.sandbox')
            ? 'https://sandbox.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/'
            : 'https://payments.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/';
    }

    public function checkoutFields(string $reference, float $amount, string $description, string $returnUrl): array
    {
        $now = now();
        $fields = [
            'pp_Version' => '1.1',
            'pp_TxnType' => 'MWALLET',
            'pp_Language' => 'EN',
            'pp_MerchantID' => config('services.jazzcash.merchant_id'),
            'pp_SubMerchantID' => '',
            'pp_Password' => config('services.jazzcash.password'),
            'pp_BankID' => 'TBANK',
            'pp_ProductID' => 'RETL',
            'pp_TxnRefNo' => $reference,
            'pp_Amount' => (string) ((int) round($amount * 100)),
            'pp_TxnCurrency' => 'PKR',
            'pp_TxnDateTime' => $now->format('YmdHis'),
            'pp_BillReference' => $reference,
            'pp_Description' => $description,
            'pp_TxnExpiryDateTime' => $now->copy()->addDay()->format('YmdHis'),
            'pp_ReturnURL' => $returnUrl,
            'ppmpf_1' => '',
            'ppmpf_2' => '',
            'ppmpf_3' => '',
            'ppmpf_4' => '',
            'ppmpf_5' => '',
        ];
        $fields['pp_SecureHash'] = $this->hash($fields);

        return $fields;
    }

    public function hash(array $fields): string
    {
        unset($fields['pp_SecureHash']);
        $fields = array_filter(
            $fields,
            fn ($value, $key) => str_starts_with((string) $key, 'pp') && $value !== '' && $value !== null,
            ARRAY_FILTER_USE_BOTH
        );
        ksort($fields);
        $values = array_values($fields);

        return strtoupper(hash_hmac('sha256', config('services.jazzcash.integrity_salt').'&'.implode('&', $values), config('services.jazzcash.integrity_salt')));
    }

    public function verify(array $payload): bool
    {
        if (! $this->configured() || empty($payload['pp_SecureHash'])) {
            return false;
        }

        return hash_equals($this->hash($payload), strtoupper((string) $payload['pp_SecureHash']));
    }

    public function successful(array $payload): bool
    {
        return ($payload['pp_ResponseCode'] ?? '') === '000';
    }
}
