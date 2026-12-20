@extends('layouts.app')
@section('title', 'Add subject')
@section('content')
<form method="POST" action="{{ route('subjects.store') }}" class="erp-card grid gap-4 p-6 md:grid-cols-2">
    @csrf
    <div><label class="mb-1 block text-sm">Name</label><input class="erp-input" name="name" required></div>
    <div><label class="mb-1 block text-sm">Code</label><input class="erp-input" name="code" required></div>
    <div><label class="mb-1 block text-sm">Type</label><select class="erp-input" name="type"><option value="core">Core</option><option value="elective">Elective</option></select></div>
    <div class="md:col-span-2"><button class="erp-btn">Save subject</button></div>
</form>
@endsection
