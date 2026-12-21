<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function queue(array $data): WhatsappMessage
    {
        return WhatsappMessage::query()->create($data + [
            'status' => 'pending_approval',
            'created_by' => auth()->id(),
        ]);
    }

    public function send(WhatsappMessage $message): WhatsappMessage
    {
        $settings = WhatsappSetting::current();

        if (! $settings->is_enabled || ! $settings->isConfigured()) {
            $message->update([
                'status' => 'failed',
                'error' => 'WhatsApp Cloud API is not configured or is disabled.',
            ]);

            return $message->fresh();
        }

        $phoneId = $settings->phone_number_id ?: config('whatsapp.phone_number_id');
        $token = $settings->access_token ?: config('whatsapp.access_token');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/\D+/', '', $message->to_phone),
            'type' => 'text',
            'text' => ['body' => $message->body],
        ];

        if ($message->template) {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/\D+/', '', $message->to_phone),
                'type' => 'template',
                'template' => [
                    'name' => $message->template,
                    'language' => ['code' => 'en'],
                ],
            ];
        }

        $response = Http::timeout(30)
            ->withToken($token)
            ->post(rtrim(config('whatsapp.graph_url'), '/').'/'.$phoneId.'/messages', $payload);

        if (! $response->successful()) {
            $message->update([
                'status' => 'failed',
                'error' => $response->json('error.message', $response->body()),
            ]);

            return $message->fresh();
        }

        $message->update([
            'status' => 'sent',
            'provider_message_id' => $response->json('messages.0.id'),
            'sent_at' => now(),
            'error' => null,
        ]);

        return $message->fresh();
    }
}
