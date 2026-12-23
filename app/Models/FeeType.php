<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeType extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'code'];

    public function structures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }
}
