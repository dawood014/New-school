<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\ParentGuardian;
use App\Models\SchoolSetting;
use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use App\Services\AI\SchoolKnowledgeBase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $token = WhatsappSetting::current()->webhook_verify_token ?: config('whatsapp.webhook_verify_token');

        if ($request->query('hub_mode') === 'subscribe' && hash_equals((string) $token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, SchoolKnowledgeBase $knowledge): Response
    {
        $entry = $request->input('entry.0.changes.0.value.messages.0');
        $from = $entry['from'] ?? null;
        $text = $entry['text']['body'] ?? null;

        WhatsappMessage::query()->create([
            'to_phone' => $from ?: 'unknown',
            'category' => 'inbound',
            'body' => $text ?: json_encode($request->all()),
            'status' => 'received',
        ]);

        if ($request->input('entry.0.changes.0.value.statuses.0.id')) {
            WhatsappMessage::query()
                ->where('provider_message_id', $request->input('entry.0.changes.0.value.statuses.0.id'))
                ->update(['status' => $request->input('entry.0.changes.0.value.statuses.0.status', 'delivered')]);
        }

        if ($from && $text) {
            $parent = ParentGuardian::query()->where('phone', 'like', '%'.substr($from, -10))->first();
            $school = SchoolSetting::current();
            $reply = $parent
                ? $knowledge->answer($text).' For personal student records, please sign in to the parent portal.'
                : 'Welcome to '.$school->school_name.'. Ask about admissions, timings, fees in general, examination schedules, or announcements. Personal student records are not shared on unverified WhatsApp chats.';

            WhatsappMessage::query()->create([
                'to_phone' => $from,
                'category' => 'assistant',
                'body' => $reply,
                'status' => 'pending_approval',
            ]);
        }

        return response('EVENT_RECEIVED', 200);
    }
}
