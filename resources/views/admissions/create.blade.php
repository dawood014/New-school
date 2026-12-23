@extends('layouts.app')
@section('title', 'Manual admission')
@section('content')
    <form method="POST" action="{{ route('admissions.store') }}" enctype="multipart/form-data" class="erp-card p-6">
        @csrf
        @include('admissions._form')
        <button class="erp-btn mt-6" type="submit">Save application</button>
    </form>
@endsection
