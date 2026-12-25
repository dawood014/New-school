<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineExamRestriction extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_id', 'online_exam_attempt_id', 'student_id', 'applied_by', 'released_by',
        'reason', 'duration_seconds', 'starts_at', 'ends_at', 'released_at', 'release_type',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }
}
