<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class FinancialYear extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'starts_on', 'ends_on', 'is_closed'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_closed' => 'boolean',
        ];
    }
}
