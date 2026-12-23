<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnlineExamQuestion extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'online_exam_id', 'question_bank_id', 'type', 'question_text', 'marks', 'correct_answer', 'marking_criteria', 'sort_order',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(OnlineExamOption::class);
    }

    public function isObjective(): bool
    {
        return in_array($this->type, ['mcq', 'true_false', 'fill_blank'], true);
    }
}
