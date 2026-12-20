@extends('layouts.app')
@section('title', 'Edit subject')
@section('content')
<form method="POST" action="{{ route('subjects.update', $subject) }}" class="erp-card grid gap-4 p-6 md:grid-cols-2">
    @csrf @method('PUT')
    <div><label class="mb-1 block text-sm">Name</label><input class="erp-input" name="name" value="{{ $subject->name }}" required></div>
    <div><label class="mb-1 block text-sm">Code</label><input class="erp-input" name="code" value="{{ $subject->code }}" required></div>
    <div><label class="mb-1 block text-sm">Type</label><select class="erp-input" name="type"><option value="core" @selected($subject->type==='core')>Core</option><option value="elective" @selected($subject->type==='elective')>Elective</option></select></div>
    <div class="md:col-span-2"><button class="erp-btn">Update subject</button></div>
</form>
@endsection
