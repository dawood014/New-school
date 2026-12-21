<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Services\AI\SchoolAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearningAssistantController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('student'), 403);
        abort_unless(AiSetting::current()->student_learning_enabled, 403, 'Student AI learning assistance is disabled.');

        $conversation = AiConversation::query()
            ->with('messages')
            ->where('user_id', $request->user()->id)
            ->where('channel', 'learning')
            ->latest()
            ->first();

        return view('ai.learning', compact('conversation'));
    }

    public function store(Request $request, SchoolAssistantService $assistant): RedirectResponse
    {
        abort_unless($request->user()->hasRole('student'), 403);
        abort_unless(AiSetting::current()->student_learning_enabled, 403);

        $data = $request->validate(['question' => ['required', 'string', 'max:1500']]);
        $assistant->reply($request->user(), $data['question'], 'homework', 'learning');

        return redirect()->route('ai.learning');
    }
}
