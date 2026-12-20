@extends('layouts.app')
@section('title', $subject->name)
@section('content')
<div class="erp-card p-6">
    <p>{{ $subject->code }} · {{ ucfirst($subject->type) }}</p>
    <p class="mt-3">Classes: {{ $subject->schoolClasses->pluck('name')->join(', ') ?: 'None' }}</p>
</div>
@endsection
