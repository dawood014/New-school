<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Services\AI\OpenAIService;
use App\Services\AI\SchoolAssistantService;
use App\Support\PublicCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function index(Request $request, OpenAIService $openai): View
    {
        $conversation = AiConversation::query()
            ->with('messages')
            ->where('user_id', $request->user()->id)
            ->where('channel', 'assistant')
            ->latest()
            ->first();

        return view('ai.assistant', [
            'conversation' => $conversation,
            'configured' => $openai->isConfigured(),
            'module' => $request->query('module'),
        ]);
    }

    public function store(Request $request, SchoolAssistantService $assistant): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'module' => ['nullable', 'string', 'max:50'],
        ]);

        $result = $assistant->reply($request->user(), $data['question'], $data['module'] ?? $this->moduleFromRoute($request));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'answer' => $result['answer'],
                'messages' => $result['conversation']->messages->map(fn ($message) => [
                    'role' => $message->role,
                    'content' => PublicCopy::clean($message->content),
                ])->values(),
            ]);
        }

        return redirect()->route('ai.assistant', ['module' => $data['module'] ?? null]);
    }

    public function widget(Request $request): JsonResponse
    {
        $conversation = AiConversation::query()
            ->with('messages')
            ->where('user_id', $request->user()->id)
            ->where('channel', 'assistant')
            ->latest()
            ->first();

        return response()->json([
            'messages' => $conversation?->messages->map(fn ($message) => [
                'role' => $message->role,
                'content' => PublicCopy::clean($message->content),
            ])->values() ?? [],
        ]);
    }

    private function moduleFromRoute(Request $request): ?string
    {
        $path = trim($request->headers->get('referer') ? parse_url($request->headers->get('referer'), PHP_URL_PATH) ?? '' : '', '/');

        return match (true) {
            str_starts_with($path, 'students') => 'students',
            str_starts_with($path, 'teachers') => 'teachers',
            str_starts_with($path, 'attendance') => 'attendance',
            str_starts_with($path, 'exams') => 'exams',
            str_starts_with($path, 'fees') => 'fees',
            str_starts_with($path, 'reports') => 'reports',
            str_starts_with($path, 'users') => 'users',
            str_starts_with($path, 'online-exams') => 'online-exams',
            default => null,
        };
    }
}
