@extends('layouts.app')
@section('title', $application->application_no)
@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="erp-card p-6 xl:col-span-2">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">{{ $application->application_no }} · {{ ucfirst($application->source) }}</p>
                    <h3 class="text-2xl font-semibold">{{ $application->fullName() }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $application->schoolClass?->name }} · {{ str_replace('_', ' ', ucfirst($application->status)) }}</p>
                </div>
            </div>
            <dl class="mt-6 grid gap-4 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Guardian</dt><dd>{{ $application->guardian_name }} · {{ $application->guardian_phone }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd>{{ $application->email ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Date of birth</dt><dd>{{ optional($application->date_of_birth)->format('d M Y') ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Admission fee</dt><dd>{{ number_format($application->admission_fee, 2) }} · {{ str_replace('_', ' ', $application->fee_status) }}</dd></div>
                <div class="md:col-span-2"><dt class="text-slate-500">Address</dt><dd>{{ $application->address ?: '—' }}</dd></div>
            </dl>
            @if ($application->student)
                <p class="mt-4 text-sm">Enrolled student: <a class="text-blue-600" href="{{ route('students.show', $application->student) }}">{{ $application->student->admission_no }}</a></p>
            @endif
        </div>
        @if (auth()->user()->hasPermission('admissions.manage'))
            <div class="space-y-4">
                @if ($application->status === 'submitted')
                    <form method="POST" action="{{ route('admissions.review', $application) }}" class="erp-card p-5">
                        @csrf
                        <button class="erp-btn w-full" type="submit">Start review</button>
                    </form>
                @endif
                @if (in_array($application->status, ['submitted','under_review','documents_verified'], true))
                    <form method="POST" action="{{ route('admissions.approve', $application) }}" class="erp-card space-y-3 p-5">
                        @csrf
                        <textarea class="erp-input" name="notes" placeholder="Approval notes"></textarea>
                        <button class="erp-btn w-full" type="submit">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admissions.reject', $application) }}" class="erp-card space-y-3 p-5">
                        @csrf
                        <textarea class="erp-input" name="notes" required placeholder="Rejection reason"></textarea>
                        <button class="erp-btn-secondary w-full" type="submit">Reject</button>
                    </form>
                @endif
                @if ($application->status === 'approved')
                    <form method="POST" action="{{ route('admissions.enroll', $application) }}" class="erp-card space-y-3 p-5">
                        @csrf
                        <select class="erp-input" name="section_id" required>
                            <option value="">Assign section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                            @endforeach
                        </select>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="create_login" value="1"> Create student login</label>
                        <button class="erp-btn w-full" type="submit">Enroll student</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="erp-card mt-6 p-6">
        <h3 class="font-semibold">Documents</h3>
        <div class="mt-4 space-y-3">
            @forelse ($application->documents as $document)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                    <div>
                        <p class="font-medium">{{ $document->title }}</p>
                        <p class="text-slate-500">{{ ucfirst($document->status) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a class="erp-btn-secondary" href="{{ asset('storage/'.$document->file_path) }}" target="_blank">Open</a>
                        @if (auth()->user()->hasPermission('admissions.manage') && $document->status === 'pending')
                            <form method="POST" action="{{ route('admissions.documents.verify', $application) }}">
                                @csrf
                                <input type="hidden" name="document_id" value="{{ $document->id }}">
                                <input type="hidden" name="status" value="verified">
                                <button class="erp-btn" type="submit">Verify</button>
                            </form>
                            <form method="POST" action="{{ route('admissions.documents.verify', $application) }}">
                                @csrf
                                <input type="hidden" name="document_id" value="{{ $document->id }}">
                                <input type="hidden" name="status" value="rejected">
                                <button class="erp-btn-secondary" type="submit">Reject</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No documents uploaded. Approval can continue without documents.</p>
            @endforelse
        </div>
    </div>

    <div class="erp-card mt-6 p-6">
        <h3 class="font-semibold">Application history</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($application->histories as $history)
                <li>{{ $history->created_at->format('d M Y H:i') }} · {{ $history->notes }} @if($history->performer) · {{ $history->performer->name }} @endif</li>
            @endforeach
        </ul>
    </div>
@endsection
