<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiEvaluation extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'online_exam_answer_id', 'suggested_marks', 'max_marks', 'explanation', 'criteria', 'status', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(OnlineExamAnswer::class, 'online_exam_answer_id');
    }
}
