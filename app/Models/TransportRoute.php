<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'transport_vehicle_id', 'driver_id', 'conductor_id', 'monthly_fee', 'status'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TransportVehicle::class, 'transport_vehicle_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportStaff::class, 'driver_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(TransportStaff::class, 'conductor_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TransportStop::class)->orderBy('stop_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TransportAssignment::class);
    }
}
