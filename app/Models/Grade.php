<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'min_percent', 'max_percent', 'gpa', 'remarks'];

    protected function casts(): array
    {
        return [
            'min_percent' => 'decimal:2',
            'max_percent' => 'decimal:2',
            'gpa' => 'decimal:2',
        ];
    }

    public static function forPercentage(float $percentage): ?self
    {
        return static::query()
            ->where('min_percent', '<=', $percentage)
            ->where('max_percent', '>=', $percentage)
            ->orderByDesc('min_percent')
            ->first();
    }
}
