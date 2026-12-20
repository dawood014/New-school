@extends('layouts.app')
@section('title', 'Edit student')
@section('content')
    <form method="POST" action="{{ route('students.update', $student) }}" enctype="multipart/form-data" class="erp-card p-6">
        @csrf
        @method('PUT')
        @include('students._form')
        <div class="mt-6"><button class="erp-btn" type="submit">Update student</button></div>
    </form>
@endsection
