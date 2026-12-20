@extends('layouts.app')
@section('title', 'Register teacher')
@section('content')
<form method="POST" action="{{ route('teachers.store') }}" enctype="multipart/form-data" class="erp-card p-6">@csrf @include('teachers._form')<div class="mt-6"><button class="erp-btn">Save teacher</button></div></form>
@endsection
