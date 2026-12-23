<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'inventory_item_id', 'type', 'quantity', 'balance_after', 'from_location_id',
        'to_location_id', 'reference', 'notes', 'created_by',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
