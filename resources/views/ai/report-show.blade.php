@extends('layouts.app')
@section('title', $report->title)
@section('content')
    <div class="mb-4 flex justify-end gap-3">
        <a class="erp-btn" href="{{ route('ai.reports.pdf', $report) }}">Download PDF</a>
    </div>
    @include('ai.partials.report-body')
@endsection
