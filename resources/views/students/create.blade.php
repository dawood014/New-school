@extends('layouts.app')
@section('title', 'Register student')
@section('content')
    <form method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="erp-card p-6">
        @csrf
        @include('students._form')
        <div class="mt-6"><button class="erp-btn" type="submit">Save student</button></div>
    </form>
@endsection
