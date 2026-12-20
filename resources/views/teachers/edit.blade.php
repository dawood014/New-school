@extends('layouts.app')
@section('title', 'Edit teacher')
@section('content')
<form method="POST" action="{{ route('teachers.update', $teacher) }}" enctype="multipart/form-data" class="erp-card p-6">@csrf @method('PUT') @include('teachers._form')<div class="mt-6"><button class="erp-btn">Update teacher</button></div></form>
@endsection
