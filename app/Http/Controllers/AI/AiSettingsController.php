<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Services\AI\OpenAIService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function index(OpenAIService $openai): View
    {
        $monthLogs = AiUsageLog::query()->where('created_at', '>=', now()->startOfMonth());

        return view('ai.settings', [
            'settings' => AiSetting::current(),
            'configured' => filled(config('ai.openai.api_key')),
            'enabled' => $openai->isConfigured(),
            'requests' => (clone $monthLogs)->count(),
            'okRequests' => (clone $monthLogs)->where('status', 'ok')->count(),
            'cost' => (clone $monthLogs)->sum('estimated_cost'),
            'tokens' => (clone $monthLogs)->sum('prompt_tokens') + (clone $monthLogs)->sum('completion_tokens'),
            'logs' => AiUsageLog::query()->with('user')->latest()->limit(25)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'model' => ['nullable', 'string', 'max:80'],
            'monthly_request_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'is_enabled' => ['nullable', 'boolean'],
            'student_learning_enabled' => ['nullable', 'boolean'],
        ]);

        AiSetting::current()->update([
            'model' => $data['model'] ?: config('ai.openai.model'),
            'monthly_request_limit' => $data['monthly_request_limit'],
            'is_enabled' => $request->boolean('is_enabled'),
            'student_learning_enabled' => $request->boolean('student_learning_enabled'),
        ]);

        return back()->with('success', 'Advanced settings saved. API keys remain in the environment file and are never shown here.');
    }
}
