<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OnlineExamAttempt extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'online_exam_id', 'student_id', 'attempt_number', 'started_at', 'submitted_at', 'expires_at', 'last_activity_at',
        'question_order', 'option_orders', 'review_flags', 'skipped_flags', 'restricted_until', 'extra_seconds', 'status', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'restricted_until' => 'datetime',
            'question_order' => 'array',
            'option_orders' => 'array',
            'review_flags' => 'array',
            'skipped_flags' => 'array',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(OnlineExamEvent::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(OnlineExamRestriction::class);
    }

    public function isRestricted(): bool
    {
        return $this->restricted_until && now()->lt($this->restricted_until);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(OnlineExamAnswer::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(OnlineExamResult::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && now()->greaterThan($this->expires_at);
    }
}
