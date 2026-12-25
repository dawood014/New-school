@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Active students</p><p class="text-2xl font-semibold">{{ $students }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Teachers</p><p class="text-2xl font-semibold">{{ $teachers }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Unpaid invoices</p><p class="text-2xl font-semibold">{{ $unpaid }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fee collected</p><p class="text-2xl font-semibold">{{ number_format($collected, 2) }}</p></div>
    </div>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <a class="erp-card p-5" href="{{ route('reports.students') }}"><h3 class="font-semibold">Student report</h3><p class="text-sm text-slate-500">Admission, class, and status listing</p></a>
        <a class="erp-card p-5" href="{{ route('reports.attendance') }}"><h3 class="font-semibold">Attendance report</h3><p class="text-sm text-slate-500">Monthly present, absent, late, and leave totals</p></a>
        <a class="erp-card p-5" href="{{ route('reports.fees') }}"><h3 class="font-semibold">Fee report</h3><p class="text-sm text-slate-500">Invoices, payments, and defaulters</p></a>
        <a class="erp-card p-5" href="{{ route('reports.exams') }}"><h3 class="font-semibold">Examination report</h3><p class="text-sm text-slate-500">Generated and published results</p></a>
        @if (auth()->user()->hasRole(['super_admin', 'school_admin', 'principal']))
            <a class="erp-card p-5" href="{{ route('reports.teacher-attendance') }}"><h3 class="font-semibold">Teacher Attendance Report</h3><p class="text-sm text-slate-500">Saved teacher attendance with filters, summaries, and export</p></a>
        @endif
    </div>
@endsection
