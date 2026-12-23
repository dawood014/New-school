<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'code', 'phone', 'address', 'status'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
