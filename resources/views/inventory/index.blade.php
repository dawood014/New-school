@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search items">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="low_stock" value="1" @checked(request('low_stock'))> Low stock only</label>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <div class="flex gap-2">
            @if ($lowStock > 0)
                <span class="rounded-full bg-amber-100 px-3 py-2 text-sm text-amber-800">{{ $lowStock }} low-stock item(s)</span>
            @endif
            <a class="erp-btn-secondary" href="{{ route('inventory.report') }}">Inventory report</a>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('inventory.categories.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Category</h3>
            <input class="erp-input" name="name" required>
            <button class="erp-btn">Save category</button>
            @foreach ($categories as $category)
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('inventory.categories.update', $category) }}" class="flex flex-1 gap-2">
                        @csrf @method('PUT')
                        <input class="erp-input" name="name" value="{{ $category->name }}" required>
                        <button class="erp-btn-secondary">Update</button>
                    </form>
                    <form method="POST" action="{{ route('inventory.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                        @csrf @method('DELETE')
                        <button class="erp-btn-secondary">Delete</button>
                    </form>
                </div>
            @endforeach
        </form>
        <form method="POST" action="{{ route('inventory.locations.store') }}" class="erp-card grid gap-3 p-5">@csrf<h3 class="font-semibold">Location</h3><input class="erp-input" name="name" required><button class="erp-btn">Save location</button></form>
        <form method="POST" action="{{ route('inventory.suppliers.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Supplier</h3>
            <input class="erp-input" name="name" placeholder="Name" required>
            <input class="erp-input" name="phone" placeholder="Phone">
            <input class="erp-input" name="email" placeholder="Email">
            <input class="erp-input" name="address" placeholder="Address">
            <button class="erp-btn md:col-span-2">Save supplier</button>
        </form>
        <form method="POST" action="{{ route('inventory.items.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Item</h3>
            <input class="erp-input" name="sku" placeholder="SKU" required>
            <input class="erp-input" name="name" placeholder="Name" required>
            <select class="erp-input" name="inventory_category_id"><option value="">Category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <select class="erp-input" name="inventory_location_id"><option value="">Location</option>@foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select>
            <input class="erp-input" name="unit" value="pcs" required>
            <input class="erp-input" type="number" step="1" min="0" name="reorder_level" value="5" required>
            <input class="erp-input" type="number" step="0.01" name="unit_cost" value="0" required>
            <button class="erp-btn md:col-span-2">Save item</button>
        </form>
        <form method="POST" action="{{ route('inventory.move') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Stock movement</h3>
            <select class="erp-input" name="inventory_item_id" required><option value="">Item</option>@foreach ($itemOptions as $item)<option value="{{ $item->id }}">{{ $item->sku }} · {{ $item->name }} ({{ $item->quantity }})</option>@endforeach</select>
            <select class="erp-input" name="type"><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment (set quantity)</option><option value="transfer">Transfer</option><option value="damage">Damaged</option><option value="loss">Lost</option></select>
            <input class="erp-input" type="number" step="1" min="1" name="quantity" required>
            <select class="erp-input" name="to_location_id"><option value="">Destination location</option>@foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select>
            <input class="erp-input md:col-span-2" name="notes" placeholder="Notes">
            <button class="erp-btn md:col-span-2">Save movement</button>
        </form>
        <form method="POST" action="{{ route('inventory.orders.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Purchase order</h3>
            <select class="erp-input" name="inventory_supplier_id" required><option value="">Supplier</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select>
            <select class="erp-input" name="inventory_item_id" required><option value="">Item</option>@foreach ($itemOptions as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
            <input class="erp-input" type="number" step="1" min="1" name="quantity" required>
            <input class="erp-input" type="number" step="0.01" name="unit_cost" required>
            <button class="erp-btn md:col-span-2">Create purchase order</button>
        </form>
        <form method="POST" action="{{ route('inventory.assets.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Asset</h3>
            <input class="erp-input" name="asset_tag" placeholder="Asset tag" required>
            <input class="erp-input" name="name" placeholder="Asset name" required>
            <input class="erp-input" name="department" placeholder="Department">
            <input class="erp-input" type="date" name="purchased_on">
            <input class="erp-input" type="number" step="0.01" name="cost" value="0" required>
            <button class="erp-btn">Save asset</button>
        </form>
        <form method="POST" action="{{ route('inventory.assets.maintain') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Asset maintenance</h3>
            <select class="erp-input" name="asset_id" required><option value="">Asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_tag }} · {{ $asset->name }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="service_date" value="{{ now()->toDateString() }}" required>
            <input class="erp-input" name="description" placeholder="Work performed" required>
            <input class="erp-input" type="number" step="0.01" name="cost" value="0" required>
            <button class="erp-btn md:col-span-2">Save maintenance</button>
        </form>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>SKU</th><th>Item</th><th>Location</th><th>Qty</th><th>Reorder</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr class="{{ $item->isLowStock() ? 'bg-amber-50' : '' }}"><td>{{ $item->sku }}</td><td>{{ $item->name }}</td><td>{{ $item->location?->name ?: '—' }}</td><td>{{ $item->quantity }}</td><td>{{ $item->reorder_level }}</td></tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No inventory items.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>PO</th><th>Supplier</th><th>Status</th><th>Total</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->po_no }}</td><td>{{ $order->supplier?->name }}</td><td>{{ ucfirst($order->status) }}</td><td>{{ number_format($order->total_amount, 2) }}</td>
                    <td class="text-right">@if ($order->status !== 'received')<form method="POST" action="{{ route('inventory.orders.receive', $order) }}">@csrf<button class="erp-btn-secondary">Receive stock</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No purchase orders.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Asset</th><th>Department</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($assets as $asset)
                <tr>
                    <td>{{ $asset->asset_tag }} · {{ $asset->name }}</td>
                    <td>{{ $asset->department ?: '—' }}</td>
                    <td>{{ ucfirst($asset->status) }}</td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('inventory.assets.status', $asset) }}" class="inline">@csrf<input type="hidden" name="status" value="damaged"><button class="erp-btn-secondary">Damaged</button></form>
                        <form method="POST" action="{{ route('inventory.assets.status', $asset) }}" class="inline">@csrf<input type="hidden" name="status" value="lost"><button class="erp-btn-secondary">Lost</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No assets registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
