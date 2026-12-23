<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunicationThread extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'parent_user_id', 'teacher_user_id', 'subject', 'status'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunicationMessage::class);
    }
}
