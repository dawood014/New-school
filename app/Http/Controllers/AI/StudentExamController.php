<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamResult;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AI\ExamEvaluationService;
use App\Services\OnlineExamRuntimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentExamController extends Controller
{
    public function index(Request $request): View
    {
        $student = $this->student($request);

        $exams = OnlineExam::query()
            ->with(['subject', 'schoolClass', 'section'])
            ->eligibleForStudent($student)
            ->latest('exam_date')
            ->get();

        $attempts = OnlineExamAttempt::query()
            ->where('student_id', $student->id)
            ->orderByDesc('attempt_number')
            ->get()
            ->unique('online_exam_id')
            ->keyBy('online_exam_id');
        $results = OnlineExamResult::query()
            ->with('exam.subject')
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->latest()
            ->get();

        return view('ai.online-exams.student-index', compact('exams', 'attempts', 'results', 'student'));
    }

    public function show(Request $request, OnlineExam $onlineExam): View
    {
        $student = $this->authorizedStudent($request, $onlineExam);
        $attempt = OnlineExamAttempt::query()
            ->where('online_exam_id', $onlineExam->id)
            ->where('student_id', $student->id)
            ->orderByDesc('attempt_number')
            ->first();
        $result = OnlineExamResult::query()
            ->with('exam')
            ->where('online_exam_id', $onlineExam->id)
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->first();

        return view('ai.online-exams.student-show', [
            'exam' => $onlineExam->load('subject'),
            'attempt' => $attempt,
            'result' => $result,
            'attemptsUsed' => OnlineExamAttempt::query()->where('online_exam_id', $onlineExam->id)->where('student_id', $student->id)->count(),
        ]);
    }

    public function start(Request $request, OnlineExam $onlineExam, OnlineExamRuntimeService $runtime): RedirectResponse
    {
        $student = $this->authorizedStudent($request, $onlineExam);

        $continuing = OnlineExamAttempt::query()
            ->where('online_exam_id', $onlineExam->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->exists();

        if (! $continuing && ! $onlineExam->isOpenNow()) {
            return back()->with('error', 'This examination is not open. Questions stay hidden until an authorized user starts it.');
        }

        if (! $continuing) {
            $request->validate(['instructions_accepted' => ['accepted']]);
        }

        $runtime->startAttempt($onlineExam, $student, (string) $request->ip(), (string) $request->userAgent());

        return redirect()->route('my-exams.take', $onlineExam);
    }

    public function take(Request $request, OnlineExam $onlineExam, ExamEvaluationService $evaluation, OnlineExamRuntimeService $runtime): View|RedirectResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam);

        if ($attempt instanceof RedirectResponse) {
            return $attempt;
        }

        $runtime->expireRestriction($attempt);
        $attempt->refresh();

        if ($runtime->submitIfExpired($attempt->fresh('exam'), $evaluation)) {
            return redirect()->route('my-exams.show', $onlineExam)->with('success', 'Time ended. Your saved answers were submitted.');
        }

        $onlineExam->load(['questions.options', 'subject', 'schoolClass']);
        $questions = $this->orderedQuestions($onlineExam, $attempt);
        $answers = $attempt->answers()->get()->keyBy('online_exam_question_id');

        return view('ai.online-exams.take', [
            'exam' => $onlineExam,
            'attempt' => $attempt,
            'questions' => $questions,
            'answers' => $answers,
            'remaining' => $this->remainingSeconds($onlineExam, $attempt),
            'restrictedSeconds' => $attempt->isRestricted() ? max(0, $attempt->restricted_until->getTimestamp() - now()->getTimestamp()) : 0,
            'paused' => $onlineExam->isPaused(),
        ]);
    }

    public function saveAnswer(Request $request, OnlineExam $onlineExam, OnlineExamRuntimeService $runtime): JsonResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam, true);

        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $runtime->expireRestriction($attempt);
        $attempt->refresh();

        if ($attempt->isRestricted()) {
            return response()->json(['message' => 'Examination access is temporarily restricted.', 'restricted' => true], 423);
        }

        if ($onlineExam->fresh()->isPaused()) {
            return response()->json(['message' => 'The examination is paused. Saved answers were kept.', 'paused' => true], 423);
        }

        if ($attempt->isExpired() || ! $onlineExam->acceptsAnswers()) {
            return response()->json(['message' => 'The examination time has ended.'], 409);
        }

        $data = $request->validate([
            'question_id' => ['required', 'exists:online_exam_questions,id'],
            'selected_option' => ['nullable', 'string', 'max:10'],
            'answer_text' => ['nullable', 'string'],
            'marked_for_review' => ['nullable', 'boolean'],
            'skipped' => ['nullable', 'boolean'],
        ]);

        abort_unless($onlineExam->questions()->whereKey($data['question_id'])->exists(), 403);

        $hasAnswer = filled($data['selected_option'] ?? null) || filled($data['answer_text'] ?? null);
        if ($hasAnswer || ! ($data['skipped'] ?? false)) {
            $attempt->answers()->updateOrCreate(
                ['online_exam_question_id' => $data['question_id']],
                [
                    'selected_option' => $data['selected_option'] ?? null,
                    'answer_text' => $data['answer_text'] ?? null,
                ]
            );
        }

        $flags = $attempt->review_flags ?? [];
        if (array_key_exists('marked_for_review', $data)) {
            $flags[(string) $data['question_id']] = (bool) $data['marked_for_review'];
        }

        $skipped = $attempt->skipped_flags ?? [];
        if (array_key_exists('skipped', $data)) {
            $skipped[(string) $data['question_id']] = (bool) $data['skipped'];
        }
        if (filled($data['selected_option'] ?? null) || filled($data['answer_text'] ?? null)) {
            $skipped[(string) $data['question_id']] = false;
        }

        $attempt->update([
            'review_flags' => $flags,
            'skipped_flags' => $skipped,
            'last_activity_at' => now(),
        ]);

        \App\Models\ActivityLog::record('online_exam.answer_saved', 'Attempt '.$attempt->id.' saved question '.$data['question_id']);

        return response()->json([
            'saved' => true,
            'remaining' => $this->remainingSeconds($onlineExam->fresh(), $attempt->fresh()),
        ]);
    }

    public function heartbeat(Request $request, OnlineExam $onlineExam, ExamEvaluationService $evaluation, OnlineExamRuntimeService $runtime): JsonResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam, true);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $runtime->expireRestriction($attempt);
        $attempt->refresh();
        $submitted = $runtime->submitIfExpired($attempt->fresh('exam'), $evaluation);

        $freshExam = $onlineExam->fresh();
        $freshAttempt = $attempt->fresh();

        return response()->json([
            'submitted' => $submitted,
            'paused' => $freshExam->isPaused(),
            'restricted' => $freshAttempt->isRestricted(),
            'restricted_seconds' => $freshAttempt->isRestricted() ? max(0, $freshAttempt->restricted_until->getTimestamp() - now()->getTimestamp()) : 0,
            'remaining' => $this->remainingSeconds($freshExam, $freshAttempt),
        ]);
    }

    public function recordEvent(Request $request, OnlineExam $onlineExam, OnlineExamRuntimeService $runtime): JsonResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam, true);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $data = $request->validate([
            'event_type' => ['required', 'in:tab_hidden,window_blur,offline,online,focus'],
            'details' => ['nullable', 'string', 'max:180'],
        ]);

        $runtime->recordEvent($attempt, $data['event_type'], $data['details'] ?? null);

        return response()->json([
            'recorded' => true,
            'warning' => 'This activity was recorded for the examination monitor. It is a warning signal, not an automatic failure.',
        ]);
    }

    public function submit(Request $request, OnlineExam $onlineExam, ExamEvaluationService $evaluation, OnlineExamRuntimeService $runtime): RedirectResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam);

        if ($attempt instanceof RedirectResponse) {
            return $attempt;
        }

        if ($onlineExam->fresh()->isPaused()) {
            return back()->with('error', 'This examination is paused. Saved answers were kept.');
        }

        $runtime->submitAttempt($attempt, $evaluation);

        return redirect()->route('my-exams.show', $onlineExam)->with('success', 'Examination submitted. Results appear here after review and publication.');
    }

    public function resultPdf(Request $request, OnlineExamResult $onlineExamResult): \Symfony\Component\HttpFoundation\Response
    {
        $student = $this->student($request);
        abort_unless((int) $onlineExamResult->student_id === (int) $student->id, 403);
        abort_unless($onlineExamResult->status === 'published', 404);
        $onlineExamResult->load(['student', 'exam.subject', 'exam.schoolClass']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('portal.online-result-pdf', ['result' => $onlineExamResult])
            ->download('online-result-'.$onlineExamResult->id.'.pdf');
    }

    private function orderedQuestions(OnlineExam $exam, OnlineExamAttempt $attempt)
    {
        $questions = $exam->questions->keyBy('id');
        $order = $attempt->question_order ?: $exam->questions->pluck('id')->all();

        return collect($order)->map(function ($id) use ($questions, $attempt) {
            $question = $questions->get($id);
            if (! $question) {
                return null;
            }
            $labels = $attempt->option_orders[$question->id] ?? $attempt->option_orders[(string) $question->id] ?? null;
            if ($labels) {
                $question->setRelation('options', $question->options->sortBy(fn ($option) => array_search($option->label, $labels, true))->values());
            }

            return $question;
        })->filter()->values();
    }

    private function remainingSeconds(OnlineExam $exam, OnlineExamAttempt $attempt): int
    {
        if (! $attempt->expires_at) {
            return 0;
        }

        $clock = $exam->isPaused() && $exam->paused_at ? $exam->paused_at : now();

        return max(0, $attempt->expires_at->getTimestamp() - $clock->getTimestamp());
    }

    private function student(Request $request)
    {
        $student = $request->user()->student;
        abort_unless($student, 403, 'Only student accounts can attempt online examinations.');

        return $student;
    }

    private function authorizedStudent(Request $request, OnlineExam $exam)
    {
        $student = $this->student($request);
        abort_unless($exam->isVisibleToStudents(), 404);
        abort_unless((int) $exam->school_class_id === (int) $student->school_class_id, 403);
        abort_if($exam->section_id && (int) $exam->section_id !== (int) $student->section_id, 403);
        abort_if($exam->academic_session_id && (int) $exam->academic_session_id !== (int) $student->academic_session_id, 403);

        return $student;
    }

    private function activeAttempt(Request $request, OnlineExam $exam, bool $json = false)
    {
        $student = $this->authorizedStudent($request, $exam);
        $attempt = OnlineExamAttempt::query()
            ->where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->orderByDesc('attempt_number')
            ->first();

        if (! $attempt) {
            return $json
                ? response()->json(['message' => 'No active attempt.'], 409)
                : redirect()->route('my-exams.show', $exam)->with('error', 'Start the examination before answering.');
        }

        return $attempt;
    }
}
