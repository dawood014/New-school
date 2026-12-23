<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineIncident extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'discipline_category_id', 'incident_date', 'title',
        'description', 'action_taken', 'follow_up_on', 'parent_notified', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'follow_up_on' => 'date',
            'parent_notified' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DisciplineCategory::class, 'discipline_category_id');
    }
}
