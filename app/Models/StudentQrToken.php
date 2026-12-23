<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentQrToken extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'token_hash', 'revoked_at'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
