<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OnlineExamAnswer extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'online_exam_attempt_id', 'online_exam_question_id', 'answer_text', 'selected_option',
        'is_correct', 'auto_marks', 'ai_suggested_marks', 'teacher_marks', 'feedback',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(OnlineExamQuestion::class, 'online_exam_question_id');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(AiEvaluation::class);
    }

    public function awardedMarks(): float
    {
        if ($this->teacher_marks !== null) {
            return (float) $this->teacher_marks;
        }

        return (float) ($this->auto_marks ?? 0);
    }
}
