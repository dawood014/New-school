@extends('layouts.public')
@section('title', 'Online admission')
@section('content')
    <div class="erp-card p-6">
        <h1 class="text-2xl font-semibold">Online admission application</h1>
        <p class="mt-2 text-sm text-slate-600">Submit the applicant details and documents. You will receive a tracking number after submission.</p>
        <form method="POST" action="{{ route('admissions.apply.store') }}" enctype="multipart/form-data" class="mt-6">
            @csrf
            @include('admissions._form')
            <button class="erp-btn mt-6" type="submit">Submit application</button>
        </form>
    </div>
@endsection
