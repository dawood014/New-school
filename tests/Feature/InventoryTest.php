<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventorySupplier;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_purchase_receipt_updates_stock_and_negative_stock_is_blocked(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)->post('/inventory/suppliers', ['name' => 'Campus Supplies'])->assertRedirect();
        $this->actingAs($admin)->post('/inventory/items', [
            'sku' => 'NB-001',
            'name' => 'Notebook',
            'unit' => 'pcs',
            'reorder_level' => 5,
            'unit_cost' => 40,
        ])->assertRedirect();

        $item = InventoryItem::query()->where('sku', 'NB-001')->firstOrFail();
        $supplier = InventorySupplier::query()->where('name', 'Campus Supplies')->firstOrFail();

        $this->actingAs($admin)->post('/inventory/orders', [
            'inventory_supplier_id' => $supplier->id,
            'inventory_item_id' => $item->id,
            'quantity' => 20,
            'unit_cost' => 40,
        ])->assertRedirect();

        $order = PurchaseOrder::query()->firstOrFail();
        $this->actingAs($admin)->post('/inventory/orders/'.$order->id.'/receive')->assertRedirect();

        $item->refresh();
        $this->assertEquals(20, (float) $item->quantity);

        $this->actingAs($admin)->post('/inventory/move', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 25,
        ])->assertRedirect()->assertSessionHas('error');

        $item->refresh();
        $this->assertEquals(20, (float) $item->quantity);
    }
}
