<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionBank extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'created_by', 'school_class_id', 'subject_id', 'chapter', 'topic', 'type', 'difficulty',
        'marks', 'question_text', 'correct_answer', 'explanation', 'marking_criteria', 'language', 'status', 'source',
    ];

    public function options(): HasMany
    {
        return $this->hasMany(QuestionBankOption::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
