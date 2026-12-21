<?php

namespace App\Jobs;

use App\Models\WhatsappMessage;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $messageId)
    {
    }

    public function handle(WhatsAppService $whatsapp): void
    {
        $message = WhatsappMessage::query()->find($this->messageId);
        if ($message && $message->status === 'approved') {
            $whatsapp->send($message);
        }
    }
}
