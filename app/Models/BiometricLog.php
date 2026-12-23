<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricLog extends Model
{
    use BelongsToSchool;

    protected $fillable = ['biometric_device_id', 'external_user_id', 'student_id', 'punched_at', 'status', 'notes'];

    protected function casts(): array
    {
        return ['punched_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
