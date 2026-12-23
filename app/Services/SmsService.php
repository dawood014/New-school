<?php

namespace App\Services;

use App\Models\SmsMessage;
use Illuminate\Support\Facades\Http;

class SmsService
{
    public function configured(): bool
    {
        return filled(config('services.sms.endpoint')) && filled(config('services.sms.api_key'));
    }

    public function send(string $phone, string $body): SmsMessage
    {
        $message = SmsMessage::query()->create([
            'to_phone' => $phone,
            'body' => $body,
            'status' => 'pending',
        ]);

        if (! $this->configured()) {
            $message->update([
                'status' => 'awaiting_configuration',
                'failure_reason' => 'SMS provider is awaiting configuration.',
            ]);

            return $message->fresh();
        }

        $response = Http::withToken(config('services.sms.api_key'))->post(config('services.sms.endpoint'), [
            'to' => $phone,
            'message' => $body,
            'sender' => config('services.sms.sender'),
        ]);

        if ($response->successful()) {
            $message->update([
                'status' => 'sent',
                'provider_reference' => (string) ($response->json('id') ?? $response->json('message_id') ?? ''),
            ]);
        } else {
            $message->update([
                'status' => 'failed',
                'failure_reason' => 'Provider returned HTTP '.$response->status(),
            ]);
        }

        return $message->fresh();
    }
}
