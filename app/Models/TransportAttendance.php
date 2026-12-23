<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = ['transport_assignment_id', 'student_id', 'attendance_date', 'trip', 'status', 'marked_by'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TransportAssignment::class, 'transport_assignment_id');
    }
}
