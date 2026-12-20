@extends('layouts.app')
@section('title', 'Register parent')
@section('content')
<form method="POST" action="{{ route('parents.store') }}" class="erp-card p-6">@csrf @include('parents._form')<div class="mt-6"><button class="erp-btn">Save parent</button></div></form>
@endsection
