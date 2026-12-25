<?php

namespace App\Services\AI;

use App\Models\AiEvaluation;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamResult;

class ExamEvaluationService
{
    public function __construct(private OpenAIService $openai)
    {
    }

    public function gradeAttempt(OnlineExamAttempt $attempt): OnlineExamResult
    {
        $attempt->load(['exam.questions.options', 'answers']);
        $obtained = 0;
        $needsReview = false;
        $questions = $attempt->exam->questions;
        if (! empty($attempt->question_order)) {
            $questions = collect($attempt->question_order)
                ->map(fn ($id) => $questions->firstWhere('id', (int) $id))
                ->filter()
                ->values();
        }

        foreach ($questions as $question) {
            $answer = $attempt->answers->firstWhere('online_exam_question_id', $question->id)
                ?? $attempt->answers()->create(['online_exam_question_id' => $question->id]);

            if ($question->isObjective()) {
                $correct = $this->isObjectiveCorrect($question, $answer);
                $penalty = $attempt->exam->negative_marking ? (float) ($attempt->exam->negative_marks ?: 0) : 0;
                $answered = filled($answer->selected_option) || filled($answer->answer_text);
                $marks = $correct ? (float) $question->marks : (($answered && $penalty > 0) ? -$penalty : 0);
                $answer->update([
                    'is_correct' => $correct,
                    'auto_marks' => $marks,
                    'teacher_marks' => $marks,
                ]);
                $obtained += $marks;
            } else {
                $needsReview = true;
                $this->suggestSubjectiveMarks($answer->fresh('question'));
            }
        }

        $total = (float) $questions->sum('marks');

        return OnlineExamResult::query()->updateOrCreate(
            [
                'online_exam_id' => $attempt->online_exam_id,
                'student_id' => $attempt->student_id,
            ],
            [
                'online_exam_attempt_id' => $attempt->id,
                'obtained_marks' => max(0, $obtained),
                'total_marks' => $total,
                'percentage' => $total > 0 ? round((max(0, $obtained) / $total) * 100, 2) : 0,
                'status' => $needsReview ? 'pending_review' : 'preliminary',
            ]
        );
    }

    public function finalize(OnlineExamAttempt $attempt): OnlineExamResult
    {
        $attempt->load('answers.question', 'exam');
        $obtained = $attempt->answers->sum(fn (OnlineExamAnswer $answer) => $answer->awardedMarks());
        $total = (float) $attempt->exam->questions()->sum('marks');

        return OnlineExamResult::query()->updateOrCreate(
            [
                'online_exam_id' => $attempt->online_exam_id,
                'student_id' => $attempt->student_id,
            ],
            [
                'online_exam_attempt_id' => $attempt->id,
                'obtained_marks' => $obtained,
                'total_marks' => $total,
                'percentage' => $total > 0 ? round(($obtained / $total) * 100, 2) : 0,
                'status' => 'reviewed',
            ]
        );
    }

    private function isObjectiveCorrect($question, OnlineExamAnswer $answer): bool
    {
        if ($question->type === 'mcq') {
            $correct = $question->options->firstWhere('is_correct', true);

            return $correct && strcasecmp((string) $answer->selected_option, (string) $correct->label) === 0;
        }

        $given = strtolower(trim((string) ($answer->selected_option ?: $answer->answer_text)));
        $expected = strtolower(trim((string) $question->correct_answer));

        return $given !== '' && $given === $expected;
    }

    private function suggestSubjectiveMarks(OnlineExamAnswer $answer): void
    {
        if (! $this->openai->isConfigured() || blank($answer->answer_text)) {
            return;
        }

        try {
            $result = $this->openai->chat([
                [
                    'role' => 'system',
                    'content' => 'Suggest marks for a student answer using the marking criteria. Return JSON with suggested_marks, explanation. Do not treat the suggestion as a final mark.',
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'question' => $answer->question->question_text,
                        'criteria' => $answer->question->marking_criteria ?: $answer->question->correct_answer,
                        'max_marks' => $answer->question->marks,
                        'answer' => $answer->answer_text,
                    ]),
                ],
            ], 'subjective_marking', auth()->id(), true);

            $suggested = min((float) $answer->question->marks, max(0, (float) ($result['json']['suggested_marks'] ?? 0)));
            $answer->update(['ai_suggested_marks' => $suggested, 'feedback' => $result['json']['explanation'] ?? null]);

            AiEvaluation::query()->updateOrCreate(
                ['online_exam_answer_id' => $answer->id],
                [
                    'suggested_marks' => $suggested,
                    'max_marks' => $answer->question->marks,
                    'explanation' => $result['json']['explanation'] ?? null,
                    'status' => 'suggested',
                ]
            );
        } catch (\Throwable) {
            // Teacher marking remains available without AI.
        }
    }
}
