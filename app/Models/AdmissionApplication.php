<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionApplication extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'application_no', 'source', 'status', 'academic_session_id', 'school_class_id', 'section_id',
        'first_name', 'last_name', 'email', 'phone', 'gender', 'date_of_birth', 'blood_group', 'religion', 'address',
        'previous_school', 'guardian_name', 'guardian_phone', 'guardian_email', 'guardian_relation', 'guardian_occupation',
        'admission_fee', 'fee_status', 'student_id', 'parent_guardian_id', 'reviewed_by', 'reviewed_at', 'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
            'admission_fee' => 'decimal:2',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function parentGuardian(): BelongsTo
    {
        return $this->belongsTo(ParentGuardian::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AdmissionHistory::class)->latest();
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function documentsVerified(): bool
    {
        return $this->documents()->exists()
            && $this->documents()->where('status', '!=', 'verified')->doesntExist();
    }
}
