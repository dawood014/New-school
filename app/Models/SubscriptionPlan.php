<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name', 'billing_cycle', 'price', 'duration_days', 'trial_days', 'max_students',
        'max_teachers', 'max_branches', 'storage_limit_mb', 'modules', 'is_active',
    ];

    protected function casts(): array
    {
        return ['modules' => 'array', 'is_active' => 'boolean', 'price' => 'decimal:2'];
    }
}
