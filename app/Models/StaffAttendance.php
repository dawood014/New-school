<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = ['teacher_id', 'attendance_date', 'status', 'check_in', 'check_out', 'remarks', 'marked_by'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
