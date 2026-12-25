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
        'created_by', 'school_class_id', 'section_id', 'subject_id', 'chapter', 'topic', 'type', 'difficulty',
        'marks', 'negative_marks', 'question_text', 'correct_answer', 'explanation', 'marking_criteria', 'language', 'status', 'source',
        'submitted_at', 'reviewed_at', 'reviewed_by', 'review_remarks',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionBankOption::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(QuestionBankReview::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
