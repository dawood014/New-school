<?php

namespace App\Services\AI;

use App\Models\AiSetting;
use App\Models\AiUsageLog;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAIService
{
    public function isConfigured(): bool
    {
        return filled(config('ai.openai.api_key')) && AiSetting::current()->is_enabled;
    }

    public function configurationMessage(): string
    {
        if (! AiSetting::current()->is_enabled) {
            return 'Advanced assistance is disabled in Advanced Settings.';
        }

        return 'The assistant service is not configured. Add the API key to the environment file, then retry.';
    }

    public function chat(array $messages, string $feature, ?int $userId = null, bool $json = false): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException($this->configurationMessage());
        }

        $settings = AiSetting::current();
        $used = AiUsageLog::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('status', 'ok')
            ->count();

        if ($used >= $settings->monthly_request_limit) {
            throw new RuntimeException('The monthly request limit has been reached.');
        }

        $model = $settings->model ?: config('ai.openai.model');
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
        ];

        if ($json) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = Http::timeout((int) config('ai.openai.timeout'))
                ->withToken(config('ai.openai.api_key'))
                ->acceptJson()
                ->post(rtrim(config('ai.openai.base_url'), '/').'/chat/completions', $payload);

            if ($response->status() === 429) {
                throw new RuntimeException('The assistant service is rate-limited. Wait a moment and retry.');
            }

            if (! $response->successful()) {
                $providerMessage = $response->json('error.message');
                throw new RuntimeException($providerMessage
                    ? 'The assistant request failed: '.$providerMessage
                    : 'The assistant request failed. Please try again.');
            }

            $content = (string) $response->json('choices.0.message.content', '');
            $promptTokens = (int) $response->json('usage.prompt_tokens', 0);
            $completionTokens = (int) $response->json('usage.completion_tokens', 0);
            $cost = ($promptTokens / 1_000_000) * config('ai.openai.input_cost_per_million')
                + ($completionTokens / 1_000_000) * config('ai.openai.output_cost_per_million');

            AiUsageLog::query()->create([
                'user_id' => $userId ?? auth()->id(),
                'feature' => $feature,
                'model' => $model,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'estimated_cost' => $cost,
                'status' => 'ok',
            ]);

            $decoded = $json ? json_decode($content, true) : null;

            return [
                'content' => $content,
                'json' => is_array($decoded) ? $decoded : null,
                'usage' => [
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'estimated_cost' => $cost,
                ],
            ];
        } catch (\Throwable $e) {
            AiUsageLog::query()->create([
                'user_id' => $userId ?? auth()->id(),
                'feature' => $feature,
                'model' => $model,
                'status' => 'error',
                'error' => $e->getMessage(),
            ]);

            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }
    }
}
