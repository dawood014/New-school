<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\InventorySupplier;
use App\Models\PurchaseOrder;
use App\Services\InventoryService;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        $items = InventoryItem::query()
            ->with(['category', 'location'])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%"))
            ->when($request->low_stock, fn ($q) => $q->whereColumn('quantity', '<=', 'reorder_level'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'itemOptions' => InventoryItem::query()->orderBy('name')->get(),
            'categories' => InventoryCategory::query()->orderBy('name')->get(),
            'locations' => InventoryLocation::query()->orderBy('name')->get(),
            'suppliers' => InventorySupplier::query()->orderBy('name')->get(),
            'orders' => PurchaseOrder::query()->with('supplier')->latest()->limit(15)->get(),
            'assets' => Asset::query()->latest()->paginate(10, ['*'], 'assets'),
            'movements' => InventoryMovement::query()->with('item')->latest()->limit(15)->get(),
            'lowStock' => InventoryItem::query()->whereColumn('quantity', '<=', 'reorder_level')->count(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        InventoryCategory::query()->create($request->validate(['name' => ['required', 'string', 'max:100', SchoolUnique::rule('inventory_categories', 'name')]]));

        return back()->with('success', 'Category saved.');
    }

    public function updateCategory(Request $request, InventoryCategory $category): RedirectResponse
    {
        $category->update($request->validate(['name' => ['required', 'string', 'max:100', SchoolUnique::rule('inventory_categories', 'name', $category->id)]]));

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(InventoryCategory $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'This category still has items and cannot be deleted.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        InventoryLocation::query()->create($request->validate(['name' => ['required', 'string', 'max:100', SchoolUnique::rule('inventory_locations', 'name')]]));

        return back()->with('success', 'Location saved.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        InventorySupplier::query()->create($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string', 'max:180'],
        ]));

        return back()->with('success', 'Supplier saved.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:40', SchoolUnique::rule('inventory_items', 'sku')],
            'name' => ['required', 'string', 'max:150'],
            'inventory_category_id' => ['nullable', 'exists:inventory_categories,id'],
            'inventory_location_id' => ['nullable', 'exists:inventory_locations,id'],
            'unit' => ['required', 'string', 'max:20'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
        InventoryItem::query()->create($data + ['quantity' => 0, 'status' => 'active']);

        return back()->with('success', 'Item saved.');
    }

    public function move(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'type' => ['required', 'in:in,out,adjustment,transfer,damage,loss'],
            'quantity' => ['required', 'integer', 'min:1'],
            'to_location_id' => ['nullable', 'exists:inventory_locations,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $item = InventoryItem::query()->findOrFail($data['inventory_item_id']);

        try {
            $this->inventory->move($item, $data['type'], (float) $data['quantity'], [
                'from_location_id' => $item->inventory_location_id,
                'to_location_id' => $data['to_location_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::record('inventory.'.$data['type'], 'Stock '.$data['type'].' for '.$item->sku);

        return back()->with('success', 'Stock updated.');
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_supplier_id' => ['required', 'exists:inventory_suppliers,id'],
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $order = PurchaseOrder::query()->create([
            'po_no' => 'PO-'.strtoupper(Str::random(8)),
            'inventory_supplier_id' => $data['inventory_supplier_id'],
            'ordered_on' => now()->toDateString(),
            'status' => 'ordered',
            'total_amount' => $data['quantity'] * $data['unit_cost'],
        ]);
        $order->items()->create([
            'inventory_item_id' => $data['inventory_item_id'],
            'quantity' => $data['quantity'],
            'unit_cost' => $data['unit_cost'],
        ]);

        return back()->with('success', 'Purchase order created.');
    }

    public function receiveOrder(PurchaseOrder $order): RedirectResponse
    {
        try {
            $this->inventory->receivePurchase($order);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock received and inventory updated.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_tag' => ['required', 'string', 'max:40', SchoolUnique::rule('assets', 'asset_tag')],
            'name' => ['required', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:100'],
            'purchased_on' => ['nullable', 'date'],
            'cost' => ['required', 'numeric', 'min:0'],
        ]);
        Asset::query()->create($data + ['status' => 'available']);

        return back()->with('success', 'Asset saved.');
    }

    public function assignAsset(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate(['department' => ['required', 'string', 'max:100']]);
        $asset->update(['department' => $data['department'], 'status' => 'assigned']);

        return back()->with('success', 'Asset assigned.');
    }

    public function markAsset(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:damaged,lost,available']]);
        $asset->update(['status' => $data['status']]);

        return back()->with('success', 'Asset status updated.');
    }

    public function maintainAsset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'service_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
        ]);
        AssetMaintenance::query()->create($data);

        return back()->with('success', 'Asset maintenance saved.');
    }

    public function report(): View
    {
        return view('inventory.report', [
            'items' => InventoryItem::query()->count(),
            'stockValue' => InventoryItem::query()->selectRaw('SUM(quantity * unit_cost) as total')->value('total') ?? 0,
            'lowStock' => InventoryItem::query()->whereColumn('quantity', '<=', 'reorder_level')->count(),
            'assets' => Asset::query()->count(),
            'rows' => InventoryItem::query()->with(['category', 'location'])->orderBy('name')->paginate(20),
        ]);
    }
}
