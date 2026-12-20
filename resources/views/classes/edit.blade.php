@extends('layouts.app')
@section('title', 'Edit class')
@section('content')
<form method="POST" action="{{ route('classes.update', $class) }}" class="erp-card grid gap-4 p-6 md:grid-cols-2">
    @csrf @method('PUT')
    <div><label class="mb-1 block text-sm">Name</label><input class="erp-input" name="name" value="{{ $class->name }}" required></div>
    <div><label class="mb-1 block text-sm">Order</label><input class="erp-input" type="number" name="numeric_order" value="{{ $class->numeric_order }}" required></div>
    <div class="md:col-span-2"><label class="mb-1 block text-sm">Description</label><textarea class="erp-input" name="description">{{ $class->description }}</textarea></div>
    <div>
        <label class="mb-1 block text-sm">Status</label>
        <select class="erp-input" name="status"><option value="active" @selected($class->status==='active')>Active</option><option value="inactive" @selected($class->status==='inactive')>Inactive</option></select>
    </div>
    <div class="md:col-span-2"><button class="erp-btn">Update class</button></div>
</form>
@endsection
