<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountCategory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'type'];

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
