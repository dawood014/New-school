<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function move(InventoryItem $item, string $type, float $quantity, array $meta = []): InventoryMovement
    {
        return DB::transaction(function () use ($item, $type, $quantity, $meta) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($quantity <= 0) {
                throw new InvalidArgumentException('Quantity must be greater than zero.');
            }

            $delta = match ($type) {
                'in', 'purchase' => $quantity,
                'out', 'damage', 'loss' => -$quantity,
                'adjustment' => $quantity - (float) $item->quantity,
                'transfer' => 0,
                default => throw new InvalidArgumentException('Unknown stock movement type.'),
            };

            if ($type === 'adjustment') {
                $quantity = abs($delta);
            }

            $newBalance = (float) $item->quantity + $delta;
            if ($newBalance < -0.0001) {
                throw new InvalidArgumentException('Stock cannot go below zero.');
            }

            $item->quantity = $newBalance;
            if (! empty($meta['to_location_id'])) {
                $item->inventory_location_id = $meta['to_location_id'];
            }
            $item->save();

            return InventoryMovement::query()->create([
                'inventory_item_id' => $item->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $item->quantity,
                'from_location_id' => $meta['from_location_id'] ?? null,
                'to_location_id' => $meta['to_location_id'] ?? null,
                'reference' => $meta['reference'] ?? null,
                'notes' => $meta['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);
        });
    }

    public function receivePurchase(PurchaseOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $order = PurchaseOrder::query()->lockForUpdate()->with('items')->findOrFail($order->id);
            if ($order->status === 'received') {
                throw new InvalidArgumentException('This purchase order has already been received.');
            }

            foreach ($order->items as $line) {
                $this->move($line->item, 'purchase', (float) $line->quantity, [
                    'reference' => $order->po_no,
                    'notes' => 'Purchase order receipt',
                ]);
            }

            $order->update(['status' => 'received']);
        });
    }
}
