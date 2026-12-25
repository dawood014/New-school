<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamEvent;
use App\Models\OnlineExamRestriction;
use App\Models\Student;
use App\Services\AI\ExamEvaluationService;
use Illuminate\Support\Facades\DB;

class OnlineExamRuntimeService
{
    public function startAttempt(OnlineExam $exam, Student $student, string $ip, string $userAgent): OnlineExamAttempt
    {
        return DB::transaction(function () use ($exam, $student, $ip, $userAgent) {
            $existing = OnlineExamAttempt::query()
                ->where('online_exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->orderByDesc('attempt_number')
                ->get();

            $active = $existing->firstWhere('status', 'in_progress');
            if ($active) {
                return $active;
            }

            $allowed = max(1, (int) ($exam->allowed_attempts ?: 1));
            abort_if($existing->count() >= $allowed, 403, 'The allowed attempt limit has been reached.');

            $questionIds = $exam->questions()->pluck('id')->all();
            if ($exam->question_count) {
                $questionIds = array_slice($questionIds, 0, (int) $exam->question_count);
            }
            if ($exam->randomize_questions) {
                shuffle($questionIds);
            }

            $optionOrders = [];
            if ($exam->randomize_options) {
                foreach ($exam->questions()->with('options')->whereIn('id', $questionIds)->get() as $question) {
                    $labels = $question->options->pluck('label')->all();
                    shuffle($labels);
                    $optionOrders[$question->id] = $labels;
                }
            }

            $attempt = OnlineExamAttempt::query()->create([
                'online_exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_number' => $existing->count() + 1,
                'started_at' => now(),
                'expires_at' => now()->addMinutes($exam->duration_minutes)->min($exam->windowEnd()),
                'last_activity_at' => now(),
                'question_order' => $questionIds,
                'option_orders' => $optionOrders,
                'review_flags' => [],
                'skipped_flags' => [],
                'status' => 'in_progress',
                'ip_address' => $ip,
                'user_agent' => substr($userAgent, 0, 500),
            ]);

            ActivityLog::record('online_exam.attempt_started', 'Student '.$student->id.' started exam '.$exam->id.' attempt '.$attempt->id);

            return $attempt;
        });
    }

    public function expireRestriction(OnlineExamAttempt $attempt): void
    {
        if (! $attempt->restricted_until || now()->lt($attempt->restricted_until)) {
            return;
        }

        OnlineExamRestriction::query()
            ->where('online_exam_attempt_id', $attempt->id)
            ->whereNull('released_at')
            ->update([
                'released_at' => now(),
                'release_type' => 'expired',
            ]);

        $attempt->update(['restricted_until' => null]);
        ActivityLog::record('online_exam.restriction_expired', 'Restriction expired for attempt '.$attempt->id);
    }

    public function recordEvent(OnlineExamAttempt $attempt, string $type, ?string $details = null): void
    {
        OnlineExamEvent::query()->create([
            'school_id' => $attempt->school_id,
            'online_exam_id' => $attempt->online_exam_id,
            'online_exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => $type,
            'details' => $details,
        ]);

        $attempt->update(['last_activity_at' => now()]);
    }

    public function submitIfExpired(OnlineExamAttempt $attempt, ExamEvaluationService $evaluation): bool
    {
        if ($attempt->status !== 'in_progress') {
            return false;
        }

        if ($attempt->exam->isPaused()) {
            return false;
        }

        if (! $attempt->isExpired() && $attempt->exam->acceptsAnswers()) {
            return false;
        }

        $this->submitAttempt($attempt, $evaluation, $attempt->isExpired() ? 'automatic' : 'closed');

        return true;
    }

    public function submitAttempt(OnlineExamAttempt $attempt, ExamEvaluationService $evaluation, string $reason = 'student'): void
    {
        DB::transaction(function () use ($attempt, $evaluation, $reason) {
            $locked = OnlineExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'in_progress') {
                return;
            }

            $locked->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'last_activity_at' => now(),
            ]);

            $evaluation->gradeAttempt($locked->fresh());
            ActivityLog::record(
                $reason === 'automatic' ? 'online_exam.auto_submitted' : 'online_exam.submitted',
                'Attempt '.$locked->id.' submitted for exam '.$locked->online_exam_id.' via '.$reason
            );
        });
    }

    public function submitActiveAttempts(OnlineExam $exam, ExamEvaluationService $evaluation, string $reason = 'stopped'): void
    {
        $exam->attempts()->where('status', 'in_progress')->each(function (OnlineExamAttempt $attempt) use ($evaluation, $reason) {
            $this->submitAttempt($attempt, $evaluation, $reason);
        });
    }

    public function extendAttemptsForPause(OnlineExam $exam, int $seconds): void
    {
        if ($seconds < 1) {
            return;
        }

        $exam->attempts()->where('status', 'in_progress')->each(function (OnlineExamAttempt $attempt) use ($seconds) {
            if ($attempt->expires_at) {
                $attempt->update(['expires_at' => $attempt->expires_at->copy()->addSeconds($seconds)]);
            }
        });
    }
}
