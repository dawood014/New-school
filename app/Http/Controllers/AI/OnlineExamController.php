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
use App\Services\Import\SpreadsheetService;
use App\Support\QuestionImportMapper;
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
            $query->whereIn('school_class_id', $classIds)
                ->where('type', 'quiz')
                ->where('created_by', $request->user()->id);
        }

        $classes = SchoolClass::query()->orderBy('numeric_order');
        $sections = Section::query()->orderBy('name');
        $subjects = Subject::query()->orderBy('name');

        if ($request->user()->hasRole('teacher') && $request->user()->teacher) {
            $classIds = $this->teacherClassIds($request);
            $subjectIds = $this->teacherSubjectIds($request);
            $classes->whereIn('id', $classIds ?: [0]);
            if ($subjectIds !== []) {
                $subjects->whereIn('id', $subjectIds);
            }
        }

        return view('ai.online-exams.index', [
            'exams' => $query->get(),
            'classes' => $classes->get(),
            'sections' => $sections->get(),
            'subjects' => $subjects->get(),
            'session' => AcademicSession::current(),
            'sessions' => AcademicSession::query()->latest()->get(),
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
            'description' => ['nullable', 'string'],
            'allowed_attempts' => ['nullable', 'integer', 'min:1', 'max:5'],
            'negative_marking' => ['nullable', 'boolean'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'randomize_questions' => ['nullable', 'boolean'],
            'randomize_options' => ['nullable', 'boolean'],
            'question_count' => ['nullable', 'integer', 'min:1'],
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
        ]);

        if ($request->user()->hasRole('teacher')) {
            abort_unless($data['type'] === 'quiz', 403, 'Teachers can only create quizzes.');
            $this->assertTeacherAssignment($request, (int) $data['school_class_id'], (int) $data['subject_id']);
        }

        $exam = OnlineExam::query()->create($data + [
            'created_by' => $request->user()->id,
            'academic_session_id' => $data['academic_session_id'] ?? AcademicSession::current()?->id,
            'allowed_attempts' => $data['allowed_attempts'] ?? 1,
            'negative_marking' => $request->boolean('negative_marking'),
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'total_marks' => 0,
            'status' => 'draft',
        ]);

        \App\Models\ActivityLog::record('online_exam.created', ($request->user()->role?->slug ?? 'user').' created exam '.$exam->id);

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
            'canControl' => ! $request->user()->hasRole('teacher') && $request->user()->hasPermission('online_exams.manage'),
        ]);
    }

    public function storeQuestion(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless(in_array($onlineExam->status, ['draft', 'scheduled', 'announced'], true), 422, 'Published examinations cannot be edited.');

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
        abort_unless(in_array($onlineExam->status, ['draft', 'scheduled', 'announced'], true), 422);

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
        abort_unless(in_array($onlineExam->status, ['draft', 'scheduled', 'announced'], true), 422, 'Published examinations cannot be edited.');

        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt,xlsx,xls'],
        ]);

        $rows = app(SpreadsheetService::class)->read($request->file('file'));
        $imported = 0;
        $failed = [];

        foreach ($rows as $row) {
            $data = QuestionImportMapper::normalize($row['payload']);
            $type = strtolower((string) ($data['type'] ?? 'mcq'));
            if (! in_array($type, ['mcq', 'true_false', 'short', 'long', 'fill_blank'], true) || blank($data['question_text'] ?? null)) {
                $failed[] = 'Row '.$row['row_number'].': question text or type is missing.';
                continue;
            }

            if ($type === 'mcq') {
                $errors = QuestionImportMapper::mcqErrors($data);
                if ($errors !== []) {
                    $failed[] = 'Row '.$row['row_number'].': '.$errors[0]['message'];
                    continue;
                }
            }

            $options = QuestionImportMapper::options($data);
            $correct = $type === 'mcq' ? QuestionImportMapper::correctLabel($data, $options) : null;

            $question = $onlineExam->questions()->create([
                'type' => $type,
                'question_text' => $data['question_text'],
                'marks' => $data['marks'] ?? 1,
                'correct_answer' => $data['correct_answer'] ?? ($correct ?: ($data['correct_option'] ?? null)),
                'marking_criteria' => $data['marking_criteria'] ?? null,
                'sort_order' => $onlineExam->questions()->count() + 1,
            ]);

            if ($type === 'mcq') {
                foreach ($options as $label => $text) {
                    $question->options()->create([
                        'label' => $label,
                        'option_text' => $text,
                        'is_correct' => $correct === $label,
                    ]);
                }
            }

            if ($type === 'true_false') {
                $answer = strtolower((string) ($data['correct_answer'] ?? 'true'));
                $question->options()->create(['label' => 'True', 'option_text' => 'True', 'is_correct' => $answer === 'true']);
                $question->options()->create(['label' => 'False', 'option_text' => 'False', 'is_correct' => $answer === 'false']);
            }

            $imported++;
        }

        $this->refreshTotalMarks($onlineExam);

        $message = $imported.' question(s) imported. '.$imported.' succeeded and '.count($failed).' failed.';
        if ($failed !== []) {
            return back()->with('success', $message)->with('error', implode(' ', array_slice($failed, 0, 5)));
        }

        return back()->with('success', $message);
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

        return back()->with('success', 'Draft questions were saved to the question bank. Submit them for Examination Controller approval, then import the approved questions here.');
    }

    public function publish(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_if(in_array($onlineExam->status, ['cancelled', 'stopped'], true), 422, 'This examination cannot be published.');

        if ($onlineExam->questions()->count() < 1) {
            return back()->with('error', 'Add at least one question before publishing.');
        }

        $this->refreshTotalMarks($onlineExam);
        $onlineExam->update([
            'status' => 'published',
            'started_at' => $onlineExam->started_at ?? now(),
            'announced_at' => $onlineExam->announced_at ?? now(),
            'paused_at' => null,
        ]);
        $onlineExam->refresh()->openAccessWindowIfNeeded();
        $this->audit($request, $onlineExam, 'online_exam.started', 'Started examination');

        return back()->with('success', 'Examination started. Eligible students can now answer questions.');
    }

    public function announce(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_if(in_array($onlineExam->status, ['cancelled', 'stopped', 'published', 'paused'], true), 422);
        abort_unless($onlineExam->questions()->exists(), 422, 'Add questions before announcing.');

        $onlineExam->update([
            'status' => 'announced',
            'announced_at' => now(),
        ]);
        $this->audit($request, $onlineExam, 'online_exam.announced', 'Announced examination');

        return back()->with('success', 'Examination announced. Students can see the schedule, but questions stay hidden until start.');
    }

    public function pause(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->status === 'published', 422, 'Only an active examination can be paused.');

        $onlineExam->update([
            'status' => 'paused',
            'paused_at' => now(),
        ]);
        $this->audit($request, $onlineExam, 'online_exam.paused', 'Paused examination');

        return back()->with('success', 'Examination paused. Saved answers were kept.');
    }

    public function resume(Request $request, OnlineExam $onlineExam, \App\Services\OnlineExamRuntimeService $runtime): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->status === 'paused', 422, 'Only a paused examination can be resumed.');

        $seconds = $onlineExam->paused_at ? max(0, now()->getTimestamp() - $onlineExam->paused_at->getTimestamp()) : 0;
        $runtime->extendAttemptsForPause($onlineExam, $seconds);
        $onlineExam->update([
            'status' => 'published',
            'paused_at' => null,
        ]);
        $this->audit($request, $onlineExam, 'online_exam.resumed', 'Resumed examination after '.$seconds.' seconds');

        return back()->with('success', 'Examination resumed. Previous answers and remaining time were preserved.');
    }

    public function update(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless(in_array($onlineExam->status, ['draft', 'scheduled', 'announced'], true), 422, 'Only draft, scheduled, or announced examinations can be edited.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'passing_marks' => ['required', 'numeric', 'min:0'],
            'allowed_attempts' => ['nullable', 'integer', 'min:1', 'max:5'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'question_count' => ['nullable', 'integer', 'min:1'],
        ]);

        $onlineExam->update($data + [
            'negative_marking' => $request->boolean('negative_marking'),
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
        ]);

        $this->audit($request, $onlineExam, 'online_exam.updated', 'Updated examination settings');

        return back()->with('success', 'Examination updated.');
    }

    public function destroy(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_if($request->user()->hasRole('teacher') && $onlineExam->type !== 'quiz', 403);
        abort_if($onlineExam->attempts()->exists(), 422, 'Examinations with attempts cannot be deleted. Cancel the examination instead.');
        abort_unless($onlineExam->status === 'draft', 422, 'Only draft examinations can be deleted.');

        $onlineExam->delete();

        return redirect()->route('online-exams.index')->with('success', 'Draft examination deleted.');
    }

    public function schedule(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($onlineExam->questions()->exists(), 422, 'Add questions before scheduling.');
        $onlineExam->update(['status' => 'scheduled']);
        $this->audit($request, $onlineExam, 'online_exam.scheduled', 'Scheduled examination');

        return back()->with('success', 'Examination scheduled. Announce it before students can see it.');
    }

    public function stop(Request $request, OnlineExam $onlineExam, \App\Services\AI\ExamEvaluationService $evaluation, \App\Services\OnlineExamRuntimeService $runtime): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $runtime->submitActiveAttempts($onlineExam, $evaluation, 'stopped');
        $onlineExam->update([
            'status' => 'stopped',
            'stopped_at' => now(),
            'stopped_by' => $request->user()->id,
            'paused_at' => null,
        ]);
        $this->audit($request, $onlineExam, 'online_exam.stopped', 'Stopped examination and submitted active attempts');

        return back()->with('success', 'Examination stopped. Saved answers were submitted and preserved.');
    }

    public function cancel(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->update(['status' => 'cancelled']);
        \App\Models\ActivityLog::record('online_exam.cancelled', 'Cancelled online examination '.$onlineExam->id);

        return back()->with('success', 'Examination cancelled.');
    }

    public function reschedule(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_if($onlineExam->status === 'cancelled', 422);

        $data = $request->validate([
            'exam_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
        ]);
        $onlineExam->update($data + ['status' => $onlineExam->status === 'stopped' ? 'published' : $onlineExam->status]);

        return back()->with('success', 'Examination rescheduled.');
    }

    public function monitor(Request $request, OnlineExam $onlineExam): View
    {
        $this->authorizeExamStaff($request, $onlineExam);

        $rows = $this->monitorRows($onlineExam);

        return view('ai.online-exams.monitor', [
            'exam' => $onlineExam->load(['schoolClass', 'section', 'subject']),
            'rows' => $rows,
            'counts' => [
                'assigned' => count($rows),
                'not_started' => collect($rows)->where('status', 'not_started')->count(),
                'attempting' => collect($rows)->where('status', 'in_progress')->count(),
                'submitted' => collect($rows)->where('status', 'submitted')->count(),
                'expired' => collect($rows)->where('status', 'expired')->count(),
            ],
            'events' => $onlineExam->events()->with('student')->latest()->limit(30)->get(),
            'restrictions' => $onlineExam->restrictions()->with('student')->latest()->limit(20)->get(),
        ]);
    }

    public function monitorFeed(Request $request, OnlineExam $onlineExam): \Illuminate\Http\JsonResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);

        return response()->json([
            'rows' => $this->monitorRows($onlineExam),
            'server_time' => now()->toDateTimeString(),
        ]);
    }

    public function restrict(Request $request, OnlineExam $onlineExam, OnlineExamAttempt $attempt): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($attempt->online_exam_id === $onlineExam->id, 404);
        abort_unless($attempt->status === 'in_progress', 422);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:30', 'max:1800'],
        ]);
        $seconds = (int) ($data['duration_seconds'] ?? 120);

        \App\Models\OnlineExamRestriction::query()->create([
            'school_id' => $onlineExam->school_id,
            'online_exam_id' => $onlineExam->id,
            'online_exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'applied_by' => $request->user()->id,
            'reason' => $data['reason'],
            'duration_seconds' => $seconds,
            'starts_at' => now(),
            'ends_at' => now()->addSeconds($seconds),
        ]);
        $attempt->update(['restricted_until' => now()->addSeconds($seconds)]);
        \App\Models\ActivityLog::record('online_exam.restricted', 'Restricted attempt '.$attempt->id.' for '.$seconds.' seconds.');

        return back()->with('success', 'Student examination access restricted. Saved answers were kept.');
    }

    public function releaseRestriction(Request $request, OnlineExam $onlineExam, OnlineExamAttempt $attempt): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($attempt->online_exam_id === $onlineExam->id, 404);

        \App\Models\OnlineExamRestriction::query()
            ->where('online_exam_attempt_id', $attempt->id)
            ->whereNull('released_at')
            ->update([
                'released_at' => now(),
                'released_by' => $request->user()->id,
                'release_type' => 'early',
            ]);
        $attempt->update(['restricted_until' => null]);
        \App\Models\ActivityLog::record('online_exam.restriction_released', 'Released restriction for attempt '.$attempt->id);

        return back()->with('success', 'Restriction released. The student can continue with saved answers.');
    }

    public function grantTime(Request $request, OnlineExam $onlineExam, OnlineExamAttempt $attempt): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_unless($attempt->online_exam_id === $onlineExam->id && $attempt->status === 'in_progress', 404);

        $data = $request->validate(['minutes' => ['required', 'integer', 'min:1', 'max:60']]);
        $attempt->update([
            'expires_at' => $attempt->expires_at->copy()->addMinutes((int) $data['minutes']),
            'extra_seconds' => $attempt->extra_seconds + ((int) $data['minutes'] * 60),
        ]);
        \App\Models\ActivityLog::record('online_exam.extra_time', 'Granted '.$data['minutes'].' extra minutes to attempt '.$attempt->id);

        return back()->with('success', 'Extra time granted and recorded.');
    }

    public function approveResults(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        abort_if($request->user()->hasRole('teacher') && $onlineExam->isOfficial(), 403);

        OnlineExamResult::query()
            ->where('online_exam_id', $onlineExam->id)
            ->whereIn('status', ['preliminary', 'reviewed'])
            ->update(['status' => 'approved']);
        $this->audit($request, $onlineExam, 'online_exam.results_approved', 'Approved examination results');

        return back()->with('success', 'Results approved. Publish them when ready.');
    }

    public function exportResults(Request $request, OnlineExam $onlineExam): StreamedResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->load(['results.student', 'schoolClass', 'subject']);

        return response()->streamDownload(function () use ($onlineExam) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Student', 'Obtained', 'Total', 'Percentage', 'Status']);
            foreach ($onlineExam->results as $result) {
                fputcsv($handle, [
                    $result->student?->fullName(),
                    $result->obtained_marks,
                    $result->total_marks,
                    $result->percentage,
                    $result->status,
                ]);
            }
            fclose($handle);
        }, 'online-exam-results-'.$onlineExam->id.'.csv', ['Content-Type' => 'text/csv']);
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
        \App\Models\ActivityLog::record('online_exam.marks_edited', 'Updated marks for answer '.$answer->id.' on examination '.$onlineExam->id);

        return back()->with('success', 'Teacher marks saved. Suggested marks were not treated as final until you approved them.');
    }

    public function publishResults(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $this->authorizeExamStaff($request, $onlineExam);
        if ($request->user()->hasRole('teacher')) {
            abort_unless($onlineExam->type === 'quiz', 403, 'Teachers cannot publish official examination results.');
        }

        if ($onlineExam->isOfficial()) {
            $unapproved = OnlineExamResult::query()
                ->where('online_exam_id', $onlineExam->id)
                ->whereNotIn('status', ['approved', 'published'])
                ->exists();
            if ($unapproved) {
                return back()->with('error', 'Approve official examination results before publishing them.');
            }
        }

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
        $this->audit($request, $onlineExam, 'online_exam.results_published', 'Published examination results');

        return back()->with('success', 'Online examination results published.');
    }

    public function reports(Request $request, OnlineExam $onlineExam): View
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->load(['results.student.schoolClass', 'results.student.section', 'schoolClass', 'subject', 'section']);

        return view('ai.online-exams.reports', ['exam' => $onlineExam]);
    }

    public function activity(Request $request): View
    {
        abort_unless($request->user()->hasPermission('online_exams.manage'), 403);

        return view('ai.online-exams.activity', [
            'logs' => \App\Models\ActivityLog::query()->with('user')->where('action', 'like', 'online_exam.%')->latest()->paginate(40),
            'events' => \App\Models\OnlineExamEvent::query()->with(['student', 'exam'])->latest()->limit(40)->get(),
        ]);
    }

    public function pdf(Request $request, OnlineExam $onlineExam): Response
    {
        $this->authorizeExamStaff($request, $onlineExam);
        $onlineExam->load(['results.student', 'schoolClass', 'subject']);

        return Pdf::loadView('ai.online-exams.pdf', ['exam' => $onlineExam])->download('online-exam-'.$onlineExam->id.'.pdf');
    }

    private function monitorRows(OnlineExam $exam): array
    {
        $students = \App\Models\Student::query()
            ->with(['schoolClass', 'section'])
            ->where('school_class_id', $exam->school_class_id)
            ->when($exam->section_id, fn ($query) => $query->where('section_id', $exam->section_id))
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        $attempts = $exam->attempts()->with('student')->get()->groupBy('student_id');
        $eventCounts = $exam->events()->selectRaw('student_id, count(*) as total')->groupBy('student_id')->pluck('total', 'student_id');

        return $students->map(function ($student) use ($exam, $attempts, $eventCounts) {
            $attempt = $attempts->get($student->id)?->sortByDesc('attempt_number')->first();
            $clock = $exam->isPaused() && $exam->paused_at ? $exam->paused_at : now();
            $remaining = $attempt?->expires_at ? max(0, $attempt->expires_at->getTimestamp() - $clock->getTimestamp()) : null;
            $expired = $attempt?->status === 'in_progress' && ! $exam->isPaused() && $attempt->isExpired();

            return [
                'attempt_id' => $attempt?->id,
                'student' => $student->fullName(),
                'admission_no' => $student->admission_no,
                'class' => $student->schoolClass?->name,
                'section' => $student->section?->name,
                'exam' => $exam->title,
                'status' => $expired ? 'expired' : ($attempt?->status ?? 'not_started'),
                'started_at' => optional($attempt?->started_at)->format('H:i:s'),
                'submitted_at' => optional($attempt?->submitted_at)->format('d M Y H:i:s'),
                'remaining' => $remaining,
                'last_activity' => optional($attempt?->last_activity_at)->diffForHumans() ?? '—',
                'submitted' => $attempt?->status === 'submitted',
                'connection' => $attempt?->last_activity_at && $attempt->last_activity_at->gt(now()->subMinutes(2)) ? 'Active' : ($attempt ? 'Idle' : 'Not started'),
                'alerts' => (int) ($eventCounts[$student->id] ?? 0),
                'restricted' => $attempt?->isRestricted() ?? false,
                'restricted_seconds' => $attempt?->isRestricted() ? max(0, $attempt->restricted_until->getTimestamp() - now()->getTimestamp()) : 0,
            ];
        })->all();
    }

    private function refreshTotalMarks(OnlineExam $exam): void
    {
        $exam->update(['total_marks' => $exam->questions()->sum('marks')]);
    }

    private function authorizeExamStaff(Request $request, OnlineExam $exam): void
    {
        abort_unless($request->user()->can('manage', $exam), 403, 'You cannot manage this examination.');

        if ($request->user()->hasRole('teacher')) {
            abort_unless(in_array((int) $exam->school_class_id, $this->teacherClassIds($request), true), 403);
        }
    }

    private function audit(Request $request, OnlineExam $exam, string $action, string $details): void
    {
        \App\Models\ActivityLog::record(
            $action,
            ($request->user()->role?->slug ?? 'user').' exam '.$exam->id.': '.$details
        );
    }

    private function assertTeacherAssignment(Request $request, int $classId, int $subjectId): void
    {
        abort_unless(in_array($classId, $this->teacherClassIds($request), true), 403);

        $subjectIds = $this->teacherSubjectIds($request);
        if ($subjectIds !== []) {
            abort_unless(in_array($subjectId, $subjectIds, true), 403, 'Teachers can only use their assigned subjects.');
        }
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

    private function teacherSubjectIds(Request $request): array
    {
        $teacher = $request->user()->teacher;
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
