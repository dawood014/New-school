<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnlineExam extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'created_by', 'academic_session_id', 'school_class_id', 'section_id', 'subject_id', 'title',
        'instructions', 'description', 'chapters', 'topics', 'exam_date', 'start_time', 'end_time', 'duration_minutes',
        'allowed_attempts', 'negative_marking', 'negative_marks', 'randomize_questions', 'randomize_options', 'question_count',
        'total_marks', 'passing_marks', 'type', 'status',
        'announced_at', 'started_at', 'paused_at', 'stopped_at', 'stopped_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'total_marks' => 'decimal:2',
            'passing_marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'negative_marking' => 'boolean',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'announced_at' => 'datetime',
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'stopped_at' => 'datetime',
        ];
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

    public function questions(): HasMany
    {
        return $this->hasMany(OnlineExamQuestion::class)->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(OnlineExamResult::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OnlineExamEvent::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(OnlineExamRestriction::class);
    }

    public function isOfficial(): bool
    {
        return $this->type !== 'quiz';
    }

    public function windowStart(): \Carbon\Carbon
    {
        return $this->exam_date->copy()->setTimeFromTimeString($this->normalizedTime($this->start_time));
    }

    public function windowEnd(): \Carbon\Carbon
    {
        return $this->exam_date->copy()->setTimeFromTimeString($this->normalizedTime($this->end_time));
    }

    private function normalizedTime(mixed $time): string
    {
        $value = substr((string) $time, 0, 8);

        return strlen($value) === 5 ? $value.':00' : $value;
    }

    public function isOpenNow(): bool
    {
        return $this->status === 'published' && now()->between($this->windowStart(), $this->windowEnd());
    }

    public function openAccessWindowIfNeeded(): void
    {
        if ($this->status !== 'published' || $this->isOpenNow()) {
            return;
        }

        $now = now();
        $this->forceFill([
            'exam_date' => $now->toDateString(),
            'start_time' => $now->format('H:i:s'),
            'end_time' => $now->copy()->endOfDay()->format('H:i:s'),
        ])->save();
    }

    public function scopeEligibleForStudent($query, \App\Models\Student $student)
    {
        return $query
            ->whereIn('status', ['announced', 'published', 'paused', 'stopped'])
            ->where('school_class_id', $student->school_class_id)
            ->where(function ($inner) use ($student) {
                $inner->whereNull('section_id')->orWhere('section_id', $student->section_id);
            })
            ->where(function ($inner) use ($student) {
                $inner->whereNull('academic_session_id')->orWhere('academic_session_id', $student->academic_session_id);
            });
    }

    public function isVisibleToStudents(): bool
    {
        return in_array($this->status, ['announced', 'published', 'paused', 'stopped'], true);
    }

    public function acceptsAnswers(): bool
    {
        return $this->isOpenNow();
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }
}
