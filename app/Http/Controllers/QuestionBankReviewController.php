<?php

namespace App\Http\Controllers;

use App\Models\QuestionBank;
use App\Models\QuestionBankReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionBankReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeController($request);

        $questions = QuestionBank::query()
            ->with(['options', 'subject', 'schoolClass', 'creator', 'reviews.reviewer'])
            ->when($request->status, fn ($query, $status) => $query->where('status', $status), fn ($query) => $query->whereIn('status', ['submitted', 'draft', 'rejected']))
            ->when($request->search, fn ($query, $search) => $query->where('question_text', 'like', "%{$search}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('ai.question-bank-reviews', [
            'questions' => $questions,
            'history' => QuestionBankReview::query()->with(['question', 'submitter', 'reviewer'])->latest()->limit(20)->get(),
        ]);
    }

    public function approve(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);
        abort_if($request->user()->id === $question->created_by && $request->user()->hasRole('teacher'), 403);

        $question->update([
            'status' => 'approved',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'review_remarks' => $request->input('remarks'),
        ]);

        QuestionBankReview::query()->create([
            'question_bank_id' => $question->id,
            'submitted_by' => $question->created_by,
            'submitted_at' => $question->submitted_at ?? $question->created_at,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'status' => 'approved',
            'remarks' => $request->input('remarks'),
        ]);

        return back()->with('success', 'Question approved for official examinations.');
    }

    public function reject(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);

        $data = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ]);

        $question->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'review_remarks' => $data['remarks'],
        ]);

        QuestionBankReview::query()->create([
            'question_bank_id' => $question->id,
            'submitted_by' => $question->created_by,
            'submitted_at' => $question->submitted_at ?? $question->created_at,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'status' => 'rejected',
            'remarks' => $data['remarks'],
        ]);

        return back()->with('success', 'Question rejected. The teacher can see the reason.');
    }

    private function authorizeController(Request $request): void
    {
        abort_if($request->user()->hasRole('teacher'), 403);
        abort_unless($request->user()->hasPermission('online_exams.manage'), 403);
    }
}
