<?php

namespace App\Http\Controllers;

use App\Models\QuestionBank;
use App\Models\QuestionBankReview;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionBankReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeController($request);

        $questions = QuestionBank::query()
            ->with(['options', 'subject', 'schoolClass', 'section', 'creator', 'reviews.reviewer'])
            ->when($request->status, fn ($query, $status) => $query->where('status', $status), fn ($query) => $query->whereIn('status', ['submitted', 'draft', 'rejected', 'approved']))
            ->when($request->search, fn ($query, $search) => $query->where('question_text', 'like', "%{$search}%"))
            ->when($request->school_class_id, fn ($query, $id) => $query->where('school_class_id', $id))
            ->when($request->subject_id, fn ($query, $id) => $query->where('subject_id', $id))
            ->when($request->difficulty, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($request->created_by, fn ($query, $id) => $query->where('created_by', $id))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('ai.question-bank-reviews', [
            'questions' => $questions,
            'history' => QuestionBankReview::query()->with(['question', 'submitter', 'reviewer'])->latest()->limit(30)->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'teachers' => User::query()->whereHas('role', fn ($query) => $query->where('slug', 'teacher'))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeController($request);

        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'chapter' => ['nullable', 'string', 'max:180'],
            'topic' => ['nullable', 'string', 'max:180'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'marks' => ['required', 'numeric', 'min:0.5'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
        ]);

        $question = QuestionBank::query()->create([
            'created_by' => $request->user()->id,
            'school_class_id' => $data['school_class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'],
            'chapter' => $data['chapter'] ?? null,
            'topic' => $data['topic'] ?? null,
            'type' => 'mcq',
            'difficulty' => $data['difficulty'],
            'marks' => $data['marks'],
            'negative_marks' => $data['negative_marks'] ?? 0,
            'question_text' => $data['question_text'],
            'correct_answer' => $data['correct_option'],
            'status' => 'approved',
            'source' => 'manual',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $field) {
            $question->options()->create([
                'label' => $label,
                'option_text' => $data[$field],
                'is_correct' => $data['correct_option'] === $label,
            ]);
        }

        QuestionBankReview::query()->create([
            'question_bank_id' => $question->id,
            'submitted_by' => $request->user()->id,
            'submitted_at' => now(),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'status' => 'approved',
            'remarks' => 'Created by examination staff.',
        ]);

        return back()->with('success', 'MCQ saved to the approved question bank.');
    }

    public function approve(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);
        abort_if($request->user()->id === $question->created_by && $request->user()->hasRole('teacher'), 403);

        $this->markReviewed($request, $question, 'approved', $request->input('remarks'));

        return back()->with('success', 'Question approved for official examinations.');
    }

    public function reject(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);

        $data = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ]);

        $this->markReviewed($request, $question, 'rejected', $data['remarks']);

        return back()->with('success', 'Question rejected. The teacher can see the reason.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $this->authorizeController($request);

        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:question_banks,id'],
            'action' => ['required', 'in:approve,reject'],
            'remarks' => [$request->input('action') === 'reject' ? 'required' : 'nullable', 'string', 'max:500'],
        ]);

        $questions = QuestionBank::query()->whereIn('id', $data['question_ids'])->get();
        foreach ($questions as $question) {
            abort_if($request->user()->id === $question->created_by && $request->user()->hasRole('teacher'), 403);
            $this->markReviewed($request, $question, $data['action'] === 'approve' ? 'approved' : 'rejected', $data['remarks'] ?? null);
        }

        return back()->with('success', $questions->count().' question(s) '.($data['action'] === 'approve' ? 'approved' : 'rejected').'.');
    }

    public function update(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);

        $data = $request->validate([
            'question_text' => ['required', 'string'],
            'marks' => ['required', 'numeric', 'min:0.5'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'topic' => ['nullable', 'string', 'max:180'],
            'chapter' => ['nullable', 'string', 'max:180'],
        ]);

        $question->update($data);

        return back()->with('success', 'Question updated.');
    }

    public function destroy(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorizeController($request);
        abort_if(\App\Models\OnlineExamQuestion::query()->where('question_bank_id', $question->id)->exists(), 422, 'This question is already used in an examination.');

        $question->options()->delete();
        $question->delete();

        return back()->with('success', 'Question deleted from the bank.');
    }

    private function markReviewed(Request $request, QuestionBank $question, string $status, ?string $remarks): void
    {
        $question->update([
            'status' => $status,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'review_remarks' => $remarks,
        ]);

        QuestionBankReview::query()->create([
            'question_bank_id' => $question->id,
            'submitted_by' => $question->created_by,
            'submitted_at' => $question->submitted_at ?? $question->created_at,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'status' => $status,
            'remarks' => $remarks,
        ]);
    }

    private function authorizeController(Request $request): void
    {
        abort_if($request->user()->hasRole('teacher'), 403);
        abort_unless($request->user()->hasPermission('online_exams.manage'), 403);
    }
}
