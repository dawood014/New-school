@extends('layouts.app')
@section('title', $student->fullName())
@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="erp-card p-6 xl:col-span-2">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">{{ $student->admission_no }}</p>
                    <h3 class="text-2xl font-semibold">{{ $student->fullName() }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $student->schoolClass?->name }} / {{ $student->section?->name }} · {{ ucfirst($student->status) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (auth()->user()->hasPermission('students.manage'))
                        <a class="erp-btn-secondary" href="{{ route('students.edit', $student) }}">Edit</a>
                    @endif
                    @if (auth()->user()->hasRole(['super_admin', 'school_admin']))
                        <button class="erp-btn-secondary" type="button" data-reset-password
                            data-name="{{ $student->fullName() }}"
                            data-id="{{ $student->admission_no }}"
                            data-login="{{ $student->user?->email ?: $student->email }}"
                            data-action="{{ route('students.reset-password', $student) }}">Reset password</button>
                    @endif
                </div>
            </div>
            <dl class="mt-6 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-slate-500">Parent</dt><dd>{{ $student->parentGuardian?->fullName() ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Session</dt><dd>{{ $student->academicSession?->name }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd>{{ $student->email ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd>{{ $student->phone ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Date of birth</dt><dd>{{ optional($student->date_of_birth)->format('d M Y') ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Admission date</dt><dd>{{ optional($student->admission_date)->format('d M Y') ?: '—' }}</dd></div>
            </dl>
        </div>
        @if (auth()->user()->hasPermission('students.manage'))
            <div class="space-y-4">
                <form method="POST" action="{{ route('students.promote', $student) }}" class="erp-card space-y-3 p-5">
                    @csrf
                    <h3 class="font-semibold">Promote</h3>
                    <select class="erp-input" name="academic_session_id">@foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select>
                    <select class="erp-input" name="school_class_id">@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
                    <select class="erp-input" name="section_id">@foreach ($sections as $section)<option value="{{ $section->id }}">{{ $section->name }}</option>@endforeach</select>
                    <button class="erp-btn w-full" type="submit">Promote student</button>
                </form>
                <form method="POST" action="{{ route('students.transfer', $student) }}" class="erp-card space-y-3 p-5">
                    @csrf
                    <h3 class="font-semibold">Transfer</h3>
                    <textarea class="erp-input" name="notes" required placeholder="Transfer notes"></textarea>
                    <button class="erp-btn-secondary w-full" type="submit">Mark transferred</button>
                </form>
                <form method="POST" action="{{ route('students.withdraw', $student) }}" class="erp-card space-y-3 p-5">
                    @csrf
                    <h3 class="font-semibold">Withdraw</h3>
                    <textarea class="erp-input" name="notes" required placeholder="Withdrawal notes"></textarea>
                    <button class="erp-btn-secondary w-full" type="submit">Withdraw student</button>
                </form>
            </div>
        @endif
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="erp-card p-5">
            <h3 class="font-semibold">Documents</h3>
            @if (auth()->user()->hasPermission('students.manage'))
                <form method="POST" action="{{ route('students.documents.store', $student) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    <input class="erp-input" name="title" placeholder="Document title" required>
                    <input class="erp-input" type="file" name="document" required>
                    <button class="erp-btn" type="submit">Upload</button>
                </form>
            @endif
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($student->documents as $document)
                    <li><a class="text-blue-600" href="{{ asset('storage/'.$document->file_path) }}" target="_blank">{{ $document->title }}</a></li>
                @empty
                    <li class="text-slate-500">No documents uploaded.</li>
                @endforelse
            </ul>
        </div>
        <div class="erp-card p-5" id="history">
            <h3 class="font-semibold">History</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($student->histories as $history)
                    <li class="rounded-xl bg-slate-50 px-3 py-2">{{ ucfirst($history->action) }} · {{ $history->schoolClass?->name }} {{ $history->section?->name }} · {{ $history->created_at->format('d M Y') }}<br><span class="text-slate-500">{{ $history->notes }}</span></li>
                @empty
                    <li class="text-slate-500">No history yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="erp-card p-5" id="attendance">
            <h3 class="font-semibold">Attendance</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($student->attendances->sortByDesc('attendance_date')->take(12) as $record)
                    <li class="rounded-xl bg-slate-50 px-3 py-2">{{ optional($record->attendance_date)->format('d M Y') }} · {{ ucfirst($record->status) }}@if($record->remarks) · {{ $record->remarks }}@endif</li>
                @empty
                    <li class="text-slate-500">No attendance records yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="erp-card p-5" id="fees">
            <h3 class="font-semibold">Fee details</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($student->invoices as $invoice)
                    <li class="rounded-xl bg-slate-50 px-3 py-2">
                        @if (auth()->user()->hasPermission('fees.view'))
                            <a class="text-blue-600" href="{{ route('fees.show', $invoice) }}">{{ $invoice->invoice_no }}</a>
                        @else
                            {{ $invoice->invoice_no }}
                        @endif
                        · {{ $invoice->billing_month }} · {{ ucfirst($invoice->status) }} · Balance {{ number_format($invoice->balance(), 2) }}
                    </li>
                @empty
                    <li class="text-slate-500">No invoices yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="erp-card p-5" id="results">
            <h3 class="font-semibold">Examination results</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($student->results as $result)
                    <li class="rounded-xl bg-slate-50 px-3 py-2">{{ $result->examination?->name ?? 'Examination' }} · {{ $result->percentage }}% · {{ $result->grade }} · {{ ucfirst($result->status) }}</li>
                @empty
                    <li class="text-slate-500">No examination results yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="erp-card p-5" id="related">
            <h3 class="font-semibold">Related information</h3>
            <dl class="mt-4 grid gap-3 text-sm">
                <div><dt class="text-slate-500">Address</dt><dd>{{ $student->address ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Blood group</dt><dd>{{ $student->blood_group ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Religion</dt><dd>{{ $student->religion ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Roll no</dt><dd>{{ $student->roll_no ?: '—' }}</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <a class="erp-btn-secondary" href="{{ route('students.print', $student) }}" target="_blank">Print profile</a>
            </div>
        </div>
    </div>
    @include('students.partials.password-reset-modal')
@endsection
