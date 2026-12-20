@extends('layouts.app')
@section('title', 'Edit parent')
@section('content')
<form method="POST" action="{{ route('parents.update', $parent) }}" class="erp-card p-6">@csrf @method('PUT') @include('parents._form')<div class="mt-6"><button class="erp-btn">Update parent</button></div></form>
@endsection
