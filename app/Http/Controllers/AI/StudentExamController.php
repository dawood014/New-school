<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamResult;
use App\Services\AI\ExamEvaluationService;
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
            ->where('status', 'published')
            ->where('school_class_id', $student->school_class_id)
            ->where(function ($query) use ($student) {
                $query->whereNull('section_id')->orWhere('section_id', $student->section_id);
            })
            ->latest('exam_date')
            ->get();

        $attempts = OnlineExamAttempt::query()->where('student_id', $student->id)->get()->keyBy('online_exam_id');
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
        $attempt = OnlineExamAttempt::query()->where('online_exam_id', $onlineExam->id)->where('student_id', $student->id)->first();
        $result = OnlineExamResult::query()
            ->where('online_exam_id', $onlineExam->id)
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->first();

        return view('ai.online-exams.student-show', [
            'exam' => $onlineExam->load('subject'),
            'attempt' => $attempt,
            'result' => $result,
        ]);
    }

    public function start(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $student = $this->authorizedStudent($request, $onlineExam);

        if (! $onlineExam->isOpenNow()) {
            return back()->with('error', 'This examination is not open. Start and end times are checked on the server.');
        }

        $attempt = OnlineExamAttempt::query()->firstOrCreate(
            ['online_exam_id' => $onlineExam->id, 'student_id' => $student->id],
            [
                'started_at' => now(),
                'expires_at' => now()->addMinutes($onlineExam->duration_minutes)->min($onlineExam->windowEnd()),
                'status' => 'in_progress',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]
        );

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('my-exams.show', $onlineExam)->with('error', 'This examination has already been submitted.');
        }

        return redirect()->route('my-exams.take', $onlineExam);
    }

    public function take(Request $request, OnlineExam $onlineExam, ExamEvaluationService $evaluation): View|RedirectResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam);

        if ($attempt instanceof RedirectResponse) {
            return $attempt;
        }

        if ($attempt->isExpired() || ! $onlineExam->isOpenNow()) {
            $this->submitAttempt($attempt, $evaluation);

            return redirect()->route('my-exams.show', $onlineExam)->with('success', 'Time ended. Your saved answers were submitted.');
        }

        $onlineExam->load('questions.options');
        $answers = $attempt->answers()->get()->keyBy('online_exam_question_id');

        return view('ai.online-exams.take', [
            'exam' => $onlineExam,
            'attempt' => $attempt,
            'answers' => $answers,
            'remaining' => $attempt->expires_at ? max(0, $attempt->expires_at->getTimestamp() - now()->getTimestamp()) : 0,
        ]);
    }

    public function saveAnswer(Request $request, OnlineExam $onlineExam): JsonResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam, true);

        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $data = $request->validate([
            'question_id' => ['required', 'exists:online_exam_questions,id'],
            'selected_option' => ['nullable', 'string', 'max:10'],
            'answer_text' => ['nullable', 'string'],
        ]);

        abort_unless($onlineExam->questions()->whereKey($data['question_id'])->exists(), 403);

        $attempt->answers()->updateOrCreate(
            ['online_exam_question_id' => $data['question_id']],
            [
                'selected_option' => $data['selected_option'] ?? null,
                'answer_text' => $data['answer_text'] ?? null,
            ]
        );

        return response()->json(['saved' => true, 'remaining' => $attempt->expires_at ? max(0, $attempt->expires_at->getTimestamp() - now()->getTimestamp()) : 0]);
    }

    public function submit(Request $request, OnlineExam $onlineExam, ExamEvaluationService $evaluation): RedirectResponse
    {
        $attempt = $this->activeAttempt($request, $onlineExam);

        if ($attempt instanceof RedirectResponse) {
            return $attempt;
        }

        $this->submitAttempt($attempt, $evaluation);

        return redirect()->route('my-exams.show', $onlineExam)->with('success', 'Examination submitted. Results appear here after teacher review and publication.');
    }

    private function submitAttempt(OnlineExamAttempt $attempt, ExamEvaluationService $evaluation): void
    {
        if ($attempt->status !== 'in_progress') {
            return;
        }

        $attempt->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $evaluation->gradeAttempt($attempt->fresh());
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
        abort_unless($exam->status === 'published', 404);
        abort_unless((int) $exam->school_class_id === (int) $student->school_class_id, 403);
        abort_if($exam->section_id && (int) $exam->section_id !== (int) $student->section_id, 403);

        return $student;
    }

    private function activeAttempt(Request $request, OnlineExam $exam, bool $json = false)
    {
        $student = $this->authorizedStudent($request, $exam);
        $attempt = OnlineExamAttempt::query()
            ->where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $attempt || $attempt->status !== 'in_progress') {
            return $json
                ? response()->json(['message' => 'No active attempt.'], 409)
                : redirect()->route('my-exams.show', $exam)->with('error', 'Start the examination before answering.');
        }

        return $attempt;
    }
}
