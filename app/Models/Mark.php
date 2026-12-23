<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mark extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'examination_subject_id', 'student_id', 'obtained_marks', 'is_absent', 'remarks', 'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'obtained_marks' => 'decimal:2',
            'is_absent' => 'boolean',
        ];
    }

    public function examinationSubject(): BelongsTo
    {
        return $this->belongsTo(ExaminationSubject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
