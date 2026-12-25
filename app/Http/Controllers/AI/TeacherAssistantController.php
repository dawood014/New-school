<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\AI\OpenAIService;
use App\Services\AI\TeacherAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherAssistantController extends Controller
{
    public function index(OpenAIService $openai): View
    {
        $user = request()->user();

        $classes = SchoolClass::query()->orderBy('numeric_order');
        $subjects = Subject::query()->orderBy('name');
        if ($user->hasRole('teacher') && $user->teacher) {
            $classIds = $this->teacherClassIds($user);
            $subjectIds = $this->teacherSubjectIds($user);
            $classes->whereIn('id', $classIds ?: [0]);
            if ($subjectIds !== []) {
                $subjects->whereIn('id', $subjectIds);
            }
        }

        return view('ai.teacher', [
            'configured' => $openai->isConfigured(),
            'classes' => $classes->get(),
            'subjects' => $subjects->get(),
            'plans' => LessonPlan::query()->with(['schoolClass', 'subject'])->latest()->limit(10)->get(),
            'questions' => QuestionBank::query()
                ->with(['options', 'subject', 'schoolClass', 'reviews.reviewer'])
                ->when($user->hasRole('teacher'), fn ($query) => $query->where('created_by', $user->id))
                ->latest()
                ->paginate(15),
            'canReview' => ! $user->hasRole('teacher') && $user->hasPermission('online_exams.manage'),
        ]);
    }

    public function lessonPlan(Request $request, TeacherAssistantService $assistant): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'topic' => ['required', 'string', 'max:180'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:180'],
        ]);

        $this->assertTeacherAssignment($request, (int) $data['school_class_id'], (int) $data['subject_id']);

        try {
            $assistant->generateLessonPlan($data);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lesson plan generated as a draft for teacher review.');
    }

    public function approvePlan(LessonPlan $plan): RedirectResponse
    {
        $plan->update(['status' => 'approved']);

        return back()->with('success', 'Lesson plan approved.');
    }

    public function generateQuestions(Request $request, TeacherAssistantService $assistant): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'topic' => ['required', 'string', 'max:180'],
            'chapter' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:mcq,true_false,short,long,fill_blank'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'count' => ['required', 'integer', 'min:1', 'max:20'],
            'purpose' => ['nullable', 'in:quiz,homework,mcq,exam_paper,question'],
        ]);

        $this->assertTeacherAssignment($request, (int) $data['school_class_id'], (int) $data['subject_id']);

        if (($data['purpose'] ?? '') === 'quiz') {
            $data['type'] = 'mcq';
        }
        if (($data['purpose'] ?? '') === 'homework') {
            $data['type'] = $data['type'] === 'mcq' ? 'short' : $data['type'];
        }

        try {
            $assistant->generateQuestions($data);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Questions saved to the bank as drafts. Approve them before classroom use.');
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'chapter' => ['nullable', 'string', 'max:180'],
            'topic' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:mcq,true_false,short,long,fill_blank'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'marks' => ['required', 'numeric', 'min:0.5'],
            'question_text' => ['required', 'string'],
            'correct_answer' => ['nullable', 'string'],
            'true_false_answer' => ['nullable', 'in:true,false'],
            'explanation' => ['nullable', 'string'],
            'marking_criteria' => ['nullable', 'string'],
            'option_a' => ['nullable', 'string'],
            'option_b' => ['nullable', 'string'],
            'option_c' => ['nullable', 'string'],
            'option_d' => ['nullable', 'string'],
            'correct_option' => ['nullable', 'in:A,B,C,D'],
        ]);

        $this->assertTeacherAssignment($request, (int) $data['school_class_id'], (int) $data['subject_id']);

        if ($data['type'] === 'mcq' && (blank($data['option_a'] ?? null) || blank($data['option_b'] ?? null) || blank($data['option_c'] ?? null) || blank($data['option_d'] ?? null) || blank($data['correct_option'] ?? null))) {
            return back()->with('error', 'MCQ questions need Options A, B, C, D and a correct answer.')->withInput();
        }
        if ($data['type'] === 'true_false') {
            $data['correct_answer'] = $data['true_false_answer'] ?? $data['correct_answer'] ?? null;
            if (! in_array(strtolower((string) $data['correct_answer']), ['true', 'false'], true)) {
                return back()->with('error', 'True/False questions need a boolean correct answer.')->withInput();
            }
        }
        if (in_array($data['type'], ['short', 'long', 'fill_blank'], true) && blank($data['correct_answer'] ?? null) && blank($data['marking_criteria'] ?? null)) {
            return back()->with('error', 'Provide an expected answer or marking rubric for this question type.')->withInput();
        }

        $question = QuestionBank::query()->create([
            'created_by' => $request->user()->id,
            'school_class_id' => $data['school_class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'],
            'chapter' => $data['chapter'] ?? null,
            'topic' => $data['topic'] ?? null,
            'type' => $data['type'],
            'difficulty' => $data['difficulty'],
            'marks' => $data['marks'],
            'question_text' => $data['question_text'],
            'correct_answer' => $data['correct_answer'] ?? $data['correct_option'] ?? null,
            'explanation' => $data['explanation'] ?? null,
            'marking_criteria' => $data['marking_criteria'] ?? null,
            'status' => 'draft',
            'source' => 'manual',
        ]);

        if ($data['type'] === 'mcq') {
            foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $field) {
                if (filled($data[$field] ?? null)) {
                    $question->options()->create([
                        'label' => $label,
                        'option_text' => $data[$field],
                        'is_correct' => ($data['correct_option'] ?? '') === $label,
                    ]);
                }
            }
        }

        if ($data['type'] === 'true_false') {
            $correct = strtolower((string) ($data['correct_answer'] ?? 'true'));
            $question->options()->create(['label' => 'True', 'option_text' => 'True', 'is_correct' => $correct === 'true']);
            $question->options()->create(['label' => 'False', 'option_text' => 'False', 'is_correct' => $correct === 'false']);
        }

        return back()->with('success', 'Question saved to the bank as a draft.');
    }

    public function destroyQuestion(QuestionBank $question): RedirectResponse
    {
        if (auth()->user()->hasRole('teacher')) {
            abort_unless((int) $question->created_by === (int) auth()->id(), 403);
            abort_if($question->status === 'approved', 403, 'Approved questions can only be removed by the Examination Controller.');
        }

        $question->options()->delete();
        $question->delete();

        return back()->with('success', 'Question deleted.');
    }

    public function approveQuestion(QuestionBank $question): RedirectResponse
    {
        abort_if(auth()->user()->hasRole('teacher'), 403, 'Teachers cannot approve their own question banks.');
        abort_unless(auth()->user()->hasPermission('online_exams.manage'), 403);

        return app(\App\Http\Controllers\QuestionBankReviewController::class)->approve(request(), $question);
    }

    public function submitQuestions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:question_banks,id'],
        ]);

        $questions = QuestionBank::query()
            ->whereIn('id', $data['question_ids'])
            ->when($request->user()->hasRole('teacher'), fn ($query) => $query->where('created_by', $request->user()->id))
            ->whereIn('status', ['draft', 'rejected'])
            ->get();

        abort_if($questions->isEmpty(), 422, 'Select draft or rejected questions from your question bank.');

        foreach ($questions as $question) {
            if (! $question->school_class_id || ! $question->subject_id) {
                return back()->with('error', 'Each submitted question needs a class and subject.');
            }
            if ($question->type === 'mcq' && $question->options()->count() < 4) {
                return back()->with('error', 'MCQ questions need Options A, B, C, and D before submission.');
            }

            $question->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'review_remarks' => null,
            ]);

            \App\Models\QuestionBankReview::query()->create([
                'question_bank_id' => $question->id,
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
                'status' => 'submitted',
                'remarks' => 'Submitted to the Examination Controller.',
            ]);
        }

        return back()->with('success', $questions->count().' question(s) submitted to the Examination Controller.');
    }

    public function updateQuestion(Request $request, QuestionBank $question): RedirectResponse
    {
        $data = $request->validate([
            'question_text' => ['required', 'string'],
            'correct_answer' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
        ]);
        if (auth()->user()->hasRole('teacher')) {
            abort_unless((int) $question->created_by === (int) auth()->id(), 403);
            abort_if(in_array($question->status, ['submitted', 'approved'], true), 403, 'Submitted or approved questions cannot be edited.');
        }

        $question->update($data);

        return back()->with('success', 'Question updated.');
    }

    private function assertTeacherAssignment(Request $request, int $classId, int $subjectId): void
    {
        $user = $request->user();
        if (! $user->hasRole('teacher') || ! $user->teacher) {
            return;
        }

        abort_unless(in_array($classId, $this->teacherClassIds($user), true), 403);

        $subjectIds = $this->teacherSubjectIds($user);
        if ($subjectIds !== []) {
            abort_unless(in_array($subjectId, $subjectIds, true), 403, 'Teachers can only use their assigned subjects.');
        }
    }

    private function teacherClassIds($user): array
    {
        $teacher = $user->teacher;
        if (! $teacher) {
            return [];
        }

        $classIds = $teacher->classSections()->pluck('school_class_id');
        $taught = \Illuminate\Support\Facades\DB::table('class_subject')->where('teacher_id', $teacher->id)->pluck('school_class_id');

        return $classIds->merge($taught)->unique()->map(fn ($id) => (int) $id)->all();
    }

    private function teacherSubjectIds($user): array
    {
        $teacher = $user->teacher;
        if (! $teacher) {
            return [];
        }

        return \Illuminate\Support\Facades\DB::table('class_subject')
            ->where('teacher_id', $teacher->id)
            ->pluck('subject_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
