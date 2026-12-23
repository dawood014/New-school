<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HrEmployee extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'user_id', 'teacher_id', 'hr_department_id', 'hr_designation_id',
        'employee_no', 'first_name', 'last_name', 'email', 'phone', 'joining_date', 'status',
    ];

    protected function casts(): array
    {
        return ['joining_date' => 'date'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'hr_department_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrDesignation::class, 'hr_designation_id');
    }

    public function salaryStructure(): HasOne
    {
        return $this->hasOne(HrSalaryStructure::class)->latestOfMany();
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(HrPayroll::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
