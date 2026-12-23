<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportVehicle extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'registration_no', 'name', 'type', 'capacity', 'status'];

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class);
    }
}
