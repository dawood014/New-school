<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryCategory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name'];

    public function books(): HasMany
    {
        return $this->hasMany(LibraryBook::class);
    }
}
