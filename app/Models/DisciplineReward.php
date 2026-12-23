<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineReward extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'title', 'description', 'awarded_on', 'recorded_by'];

    protected function casts(): array
    {
        return ['awarded_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
