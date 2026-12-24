<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamResult;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AI\ExamEvaluationService;
use App\Services\AI\OpenAIService;
use App\Services\AI\TeacherAssistantService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OnlineExamController extends Controller
{
    public function index(Request $request): View
    {
        $query = OnlineExam::query()->with(['schoolClass', 'section', 'subject'])->withCount(['questions', 'attempts'])->latest();

        if ($request->user()->hasRole('teacher') && $request->user()->teacher) {
            $classIds = $this->teacherClassIds($request);
            $query->whereIn('school_class_id', $classIds);
        }

        return view('ai.online-exams.index', [
            'exams' => $query->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'session' => AcademicSession::current(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string'],
            'chapters' => ['nullable', 'string', 'max:180'],
            'topics' => ['nullable', 'string', 'max:180'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'passing_marks' => ['required', 'numeric', 'min:0'],
            'type' => ['required', 'in:quiz,midterm,final,practice'],
        ]);

        $exam = OnlineExam::query()->create($data + [
            'created_by' => $request->user()->id,
            'academic_session_id' => AcademicSession::current()?->id,
            'total_marks' => 0,
            'status' => 'draft',
        ]);

        return redirect()->route('online-exams.show', $exam)->with('success', 'Online examination created as a draft.');
    }

    public function show(Request $request, OnlineExam $onlineExam): View
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->load(['questions.options', 'attempts.student', 'results.student', 'schoolClass', 'section', 'subject']);

        return view('ai.online-exams.show', [
            'exam' => $onlineExam,
            'bank' => QuestionBank::query()
                ->with('options')
                ->where('status', 'approved')
                ->where('school_class_id', $onlineExam->school_class_id)
                ->where('subject_id', $onlineExam->subject_id)
                ->latest()
                ->get(),
            'configured' => app(OpenAIService::class)->isConfigured(),
        ]);
    }

    public function storeQuestion(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->status === 'draft', 422, 'Published examinations cannot be edited.');

        $data = $request->validate([
            'type' => ['required', 'in:mcq,true_false,short,long,fill_blank'],
            'question_text' => ['required', 'string'],
            'marks' => ['required', 'numeric', 'min:0.5'],
            'correct_answer' => ['nullable', 'string'],
            'true_false_answer' => ['nullable', 'in:true,false'],
            'marking_criteria' => ['nullable', 'string'],
            'options' => ['nullable', 'array'],
            'options.*.text' => ['nullable', 'string'],
            'correct_option' => ['nullable', 'string'],
        ]);

        if ($data['type'] === 'true_false') {
            $data['correct_answer'] = $data['true_false_answer'] ?? $data['correct_answer'] ?? 'true';
        }
        if ($data['type'] === 'mcq' && blank($data['correct_option'] ?? null)) {
            return back()->with('error', 'Select the correct MCQ option.');
        }
        if (in_array($data['type'], ['short', 'long', 'fill_blank'], true) && blank($data['correct_answer'] ?? null) && blank($data['marking_criteria'] ?? null)) {
            return back()->with('error', 'Provide an expected answer or marking rubric for this question type.');
        }

        $question = $onlineExam->questions()->create([
            'type' => $data['type'],
            'question_text' => $data['question_text'],
            'marks' => $data['marks'],
            'correct_answer' => $data['correct_answer'] ?? null,
            'marking_criteria' => $data['marking_criteria'] ?? null,
            'sort_order' => $onlineExam->questions()->count() + 1,
        ]);

        if ($data['type'] === 'mcq') {
            foreach (['A', 'B', 'C', 'D'] as $label) {
                $text = $data['options'][$label]['text'] ?? null;
                if (filled($text)) {
                    $question->options()->create([
                        'label' => $label,
                        'option_text' => $text,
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

        $this->refreshTotalMarks($onlineExam);

        return back()->with('success', 'Question added.');
    }

    public function importBank(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->status === 'draft', 422);

        $ids = $request->validate(['question_ids' => ['required', 'array'], 'question_ids.*' => ['exists:question_banks,id']])['question_ids'];
        $questions = QuestionBank::query()->with('options')->whereIn('id', $ids)->where('status', 'approved')->get();

        foreach ($questions as $bankQuestion) {
            $question = $onlineExam->questions()->create([
                'question_bank_id' => $bankQuestion->id,
                'type' => $bankQuestion->type,
                'question_text' => $bankQuestion->question_text,
                'marks' => $bankQuestion->marks,
                'correct_answer' => $bankQuestion->correct_answer,
                'marking_criteria' => $bankQuestion->marking_criteria,
                'sort_order' => $onlineExam->questions()->count() + 1,
            ]);

            foreach ($bankQuestion->options as $option) {
                $question->options()->create($option->only(['label', 'option_text', 'is_correct']));
            }
        }

        $this->refreshTotalMarks($onlineExam);

        return back()->with('success', $questions->count().' approved question(s) imported.');
    }

    public function csvTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['type', 'question_text', 'marks', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'correct_answer', 'marking_criteria']);
            fputcsv($handle, ['mcq', 'What is 2 + 2?', '1', '3', '4', '5', '6', 'B', '4', '']);
            fputcsv($handle, ['true_false', 'The earth is round.', '1', '', '', '', '', '', 'true', '']);
            fputcsv($handle, ['short', 'Name two prime numbers.', '2', '', '', '', '', '', '2 and 3', '1 mark for each correct prime']);
            fputcsv($handle, ['fill_blank', 'Water freezes at ____ degrees Celsius.', '1', '', '', '', '', '', '0', '']);
            fclose($handle);
        }, 'online-exam-mcq-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function importCsv(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->status === 'draft', 422, 'Published examinations cannot be edited.');

        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle) ?: [];
        $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = [];
            foreach ($header as $index => $column) {
                $data[$column] = $row[$index] ?? null;
            }

            $type = $data['type'] ?? 'mcq';
            if (! in_array($type, ['mcq', 'true_false', 'short', 'long', 'fill_blank'], true) || blank($data['question_text'] ?? null)) {
                continue;
            }

            $question = $onlineExam->questions()->create([
                'type' => $type,
                'question_text' => $data['question_text'],
                'marks' => $data['marks'] ?? 1,
                'correct_answer' => $data['correct_answer'] ?? ($data['correct_option'] ?? null),
                'marking_criteria' => $data['marking_criteria'] ?? null,
                'sort_order' => $onlineExam->questions()->count() + 1,
            ]);

            if ($type === 'mcq') {
                foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $field) {
                    if (filled($data[$field] ?? null)) {
                        $question->options()->create([
                            'label' => $label,
                            'option_text' => $data[$field],
                            'is_correct' => strtoupper((string) ($data['correct_option'] ?? '')) === $label,
                        ]);
                    }
                }
            }

            if ($type === 'true_false') {
                $correct = strtolower((string) ($data['correct_answer'] ?? 'true'));
                $question->options()->create(['label' => 'True', 'option_text' => 'True', 'is_correct' => $correct === 'true']);
                $question->options()->create(['label' => 'False', 'option_text' => 'False', 'is_correct' => $correct === 'false']);
            }

            $imported++;
        }

        fclose($handle);
        $this->refreshTotalMarks($onlineExam);

        return back()->with('success', $imported.' question(s) imported from the CSV template.');
    }

    public function generateQuestions(Request $request, OnlineExam $onlineExam, TeacherAssistantService $assistant): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:mcq,true_false,short,long,fill_blank'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'count' => ['required', 'integer', 'min:1', 'max:15'],
        ]);

        try {
            $assistant->generateQuestions($data + [
                'school_class_id' => $onlineExam->school_class_id,
                'subject_id' => $onlineExam->subject_id,
                'purpose' => 'exam',
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Draft questions were saved to the question bank. Approve them in Teacher Assistant, then import them here.');
    }

    public function publish(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);

        if ($onlineExam->questions()->count() < 1) {
            return back()->with('error', 'Add at least one question before publishing.');
        }

        $this->refreshTotalMarks($onlineExam);
        $onlineExam->update(['status' => 'published']);

        return back()->with('success', 'Online examination published.');
    }

    public function review(Request $request, OnlineExam $onlineExam, OnlineExamAttempt $attempt): View
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($attempt->online_exam_id === $onlineExam->id, 404);
        $attempt->load(['student', 'answers.question.options', 'answers.evaluation', 'result']);

        return view('ai.online-exams.review', compact('onlineExam', 'attempt') + ['exam' => $onlineExam]);
    }

    public function markAnswer(Request $request, OnlineExam $onlineExam, OnlineExamAnswer $answer, ExamEvaluationService $evaluation): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($answer->attempt->online_exam_id === $onlineExam->id, 404);

        $data = $request->validate([
            'teacher_marks' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string'],
        ]);

        if ((float) $data['teacher_marks'] > (float) $answer->question->marks) {
            return back()->with('error', 'Marks cannot exceed the question total.');
        }

        $answer->update([
            'teacher_marks' => $data['teacher_marks'],
            'feedback' => $data['feedback'] ?? $answer->feedback,
        ]);
        $answer->evaluation?->update(['status' => 'approved', 'reviewed_by' => $request->user()->id]);
        $evaluation->finalize($answer->attempt);

        return back()->with('success', 'Teacher marks saved. Suggested marks were not treated as final until you approved them.');
    }

    public function publishResults(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);

        $pending = OnlineExamResult::query()
            ->where('online_exam_id', $onlineExam->id)
            ->where('status', 'pending_review')
            ->exists();

        if ($pending) {
            return back()->with('error', 'Subjective answers still need teacher approval before results can be published.');
        }

        OnlineExamResult::query()->where('online_exam_id', $onlineExam->id)->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return back()->with('success', 'Online examination results published.');
    }

    public function pdf(Request $request, OnlineExam $onlineExam): Response
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->load(['results.student', 'schoolClass', 'subject']);

        return Pdf::loadView('ai.online-exams.pdf', ['exam' => $onlineExam])->download('online-exam-'.$onlineExam->id.'.pdf');
    }

    private function refreshTotalMarks(OnlineExam $exam): void
    {
        $exam->update(['total_marks' => $exam->questions()->sum('marks')]);
    }

    private function authorizeExamStaff(Request $request, OnlineExam $exam): void
    {
        if ($request->user()->hasPermission('online_exams.manage') && ! $request->user()->hasRole('teacher')) {
            return;
        }

        abort_unless(in_array($exam->school_class_id, $this->teacherClassIds($request), true), 403);
    }

    private function teacherClassIds(Request $request): array
    {
        $teacher = $request->user()->teacher;
        if (! $teacher) {
            return [];
        }

        $classIds = $teacher->classSections()->pluck('school_class_id');
        $taught = \Illuminate\Support\Facades\DB::table('class_subject')->where('teacher_id', $teacher->id)->pluck('school_class_id');

        return $classIds->merge($taught)->unique()->map(fn ($id) => (int) $id)->all();
    }
}
