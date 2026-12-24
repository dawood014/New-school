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
        return view('ai.teacher', [
            'configured' => $openai->isConfigured(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'plans' => LessonPlan::query()->with(['schoolClass', 'subject'])->latest()->limit(10)->get(),
            'questions' => QuestionBank::query()->with(['options', 'subject', 'schoolClass'])->latest()->paginate(15),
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

        if ($data['type'] === 'mcq' && (blank($data['option_a'] ?? null) || blank($data['correct_option'] ?? null))) {
            return back()->with('error', 'MCQ questions need options and a correct answer.')->withInput();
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
        $question->options()->delete();
        $question->delete();

        return back()->with('success', 'Question deleted.');
    }

    public function approveQuestion(QuestionBank $question): RedirectResponse
    {
        $question->update(['status' => 'approved']);

        return back()->with('success', 'Question approved.');
    }

    public function updateQuestion(Request $request, QuestionBank $question): RedirectResponse
    {
        $data = $request->validate([
            'question_text' => ['required', 'string'],
            'correct_answer' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
        ]);
        $question->update($data);

        return back()->with('success', 'Question updated.');
    }
}
