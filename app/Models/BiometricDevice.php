<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiometricDevice extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'device_code', 'secret_hash', 'location', 'status', 'last_sync_at'];

    protected $hidden = ['secret_hash'];

    public function logs(): HasMany
    {
        return $this->hasMany(BiometricLog::class);
    }
}
