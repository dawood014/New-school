<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineExamEvent extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_id', 'online_exam_attempt_id', 'student_id', 'event_type', 'details',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }
}
