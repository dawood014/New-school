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
        'instructions', 'chapters', 'topics', 'exam_date', 'start_time', 'end_time', 'duration_minutes',
        'total_marks', 'passing_marks', 'type', 'status',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'total_marks' => 'decimal:2',
            'passing_marks' => 'decimal:2',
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
}
