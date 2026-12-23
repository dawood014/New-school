<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryPublisher extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name'];

    public function books(): HasMany
    {
        return $this->hasMany(LibraryBook::class);
    }
}
