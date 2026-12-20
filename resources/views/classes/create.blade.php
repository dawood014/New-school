@extends('layouts.app')
@section('title', 'Create class')
@section('content')
<form method="POST" action="{{ route('classes.store') }}" class="erp-card grid gap-4 p-6 md:grid-cols-2">
    @csrf
    <div><label class="mb-1 block text-sm">Name</label><input class="erp-input" name="name" required></div>
    <div><label class="mb-1 block text-sm">Order</label><input class="erp-input" type="number" name="numeric_order" value="1" required></div>
    <div class="md:col-span-2"><label class="mb-1 block text-sm">Description</label><textarea class="erp-input" name="description"></textarea></div>
    <input type="hidden" name="status" value="active">
    <div><button class="erp-btn">Save class</button></div>
</form>
@endsection
