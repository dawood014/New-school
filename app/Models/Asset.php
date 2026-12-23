<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'asset_tag', 'name', 'department', 'purchased_on', 'cost', 'status'];

    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'cost' => 'decimal:2'];
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class);
    }
}
