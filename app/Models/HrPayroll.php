<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrPayroll extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'hr_employee_id', 'salary_month', 'basic_salary', 'allowances', 'deductions', 'net_salary', 'status',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'allowances' => 'decimal:2',
            'deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(HrSalaryPayment::class);
    }
}
