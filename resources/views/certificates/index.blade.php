@extends('layouts.app')
@section('title', 'Certificates & Documents')
@section('content')
    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search certificates">
        <button class="erp-btn-secondary" type="submit">Filter</button>
    </form>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('certificates.templates.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Certificate template</h3>
            <input class="erp-input" name="name" placeholder="Template name" required>
            <select class="erp-input" name="type">
                @foreach (['character','bonafide','transfer','leaving','enrollment','student_id','teacher_id','custom'] as $type)
                    <option value="{{ $type }}">{{ str_replace('_', ' ', ucfirst($type)) }}</option>
                @endforeach
            </select>
            <textarea class="erp-input" name="body" rows="4" placeholder="Use @{{name}}, @{{school}}, @{{admission_no}}, @{{class}}, @{{section}}" required></textarea>
            <input class="erp-input" name="signature_name" placeholder="Signature name">
            <button class="erp-btn" type="submit">Save template</button>
        </form>
        <form method="POST" action="{{ route('certificates.issue') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Issue certificate</h3>
            <input class="erp-input" name="title" placeholder="Certificate title" required>
            <select class="erp-input" name="type">
                @foreach (['character','bonafide','transfer','leaving','enrollment','student_id','teacher_id','custom'] as $type)
                    <option value="{{ $type }}">{{ str_replace('_', ' ', ucfirst($type)) }}</option>
                @endforeach
            </select>
            <select class="erp-input" name="certificate_template_id"><option value="">Template</option>@foreach ($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select>
            <select class="erp-input" name="student_id"><option value="">Student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }} · {{ $student->admission_no }}</option>@endforeach</select>
            <select class="erp-input" name="teacher_id"><option value="">Teacher</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->fullName() }}</option>@endforeach</select>
            <button class="erp-btn" type="submit">Issue certificate</button>
        </form>
        <form method="POST" action="{{ route('certificates.documents.store') }}" enctype="multipart/form-data" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Upload document</h3>
            <input class="erp-input" name="title" required>
            <input class="erp-input" name="category" value="general" required>
            <input class="erp-input" type="file" name="document" required>
            <button class="erp-btn" type="submit">Upload</button>
        </form>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Printable ID cards</h3>
            <div class="mt-3 space-y-2 text-sm">
                @foreach ($students->take(8) as $student)
                    <a class="block text-blue-600" href="{{ route('certificates.student-id', $student) }}">Student ID · {{ $student->fullName() }}</a>
                @endforeach
                @foreach ($teachers as $teacher)
                    <a class="block text-blue-600" href="{{ route('certificates.teacher-id', $teacher) }}">Teacher ID · {{ $teacher->fullName() }}</a>
                @endforeach
            </div>
        </div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Number</th><th>Title</th><th>Person</th><th></th></tr></thead>
            <tbody>
            @forelse ($issued as $certificate)
                <tr>
                    <td>{{ $certificate->certificate_no }}</td>
                    <td>{{ $certificate->title }}</td>
                    <td>{{ $certificate->student?->fullName() ?: $certificate->teacher?->fullName() }}</td>
                    <td class="text-right"><a class="text-blue-600" href="{{ route('certificates.pdf', $certificate) }}">PDF</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No certificates issued.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $issued->links() }}</div>
@endsection
