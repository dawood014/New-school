@extends('layouts.app')
@section('title', 'Inventory report')
@section('content')
    <div class="grid gap-4 md:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Items</p><p class="text-2xl font-semibold">{{ $items }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Stock value</p><p class="text-2xl font-semibold">{{ number_format($stockValue, 2) }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Low stock</p><p class="text-2xl font-semibold">{{ $lowStock }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Assets</p><p class="text-2xl font-semibold">{{ $assets }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>SKU</th><th>Item</th><th>Category</th><th>Qty</th></tr></thead>
            <tbody>
            @forelse ($rows as $item)
                <tr><td>{{ $item->sku }}</td><td>{{ $item->name }}</td><td>{{ $item->category?->name ?: '—' }}</td><td>{{ $item->quantity }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No inventory records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
