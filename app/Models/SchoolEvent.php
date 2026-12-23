<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolEvent extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'title', 'type', 'starts_at', 'ends_at', 'location',
        'description', 'requires_registration', 'notify', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'requires_registration' => 'boolean',
            'notify' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(SchoolEventRegistration::class);
    }
}
