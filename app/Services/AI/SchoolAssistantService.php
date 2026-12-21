<?php

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\User;

class SchoolAssistantService
{
    public function __construct(
        private OpenAIService $openai,
        private SchoolKnowledgeBase $knowledge,
    ) {
    }

    public function reply(User $user, string $question, ?string $module = null, string $channel = 'assistant'): array
    {
        $conversation = AiConversation::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'channel' => $channel,
                'module' => $module,
            ],
            ['title' => 'School assistant']
        );

        $conversation->messages()->create(['role' => 'user', 'content' => $question]);

        $fallback = $this->knowledge->answer($question, $module);
        $source = 'knowledge_base';
        $answer = $fallback;

        if ($this->openai->isConfigured()) {
            try {
                $result = $this->openai->chat([
                    [
                        'role' => 'system',
                        'content' => "You are the School ERP software assistant. Use only this approved knowledge base. Do not invent features. Do not reveal student, parent, fee, or exam records. User role: {$user->role?->name}. Current module: ".($module ?: 'general').".\n\n".$this->knowledge->documentation(),
                    ],
                    ['role' => 'user', 'content' => $question],
                ], 'assistant', $user->id);
                $answer = $result['content'] ?: $fallback;
                $source = 'openai';
            } catch (\Throwable) {
                $answer = $fallback."\n\nOpenAI is currently unavailable, so this answer comes from the built-in software guide.";
            }
        } else {
            $answer = $fallback."\n\nOpenAI is not configured, so this answer comes from the built-in software guide.";
        }

        $conversation->messages()->create(['role' => 'assistant', 'content' => $answer]);

        return [
            'conversation' => $conversation->fresh('messages'),
            'answer' => $answer,
            'source' => $source,
        ];
    }
}
