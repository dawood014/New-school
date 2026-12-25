@extends('layouts.app')
@section('title', 'Students')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search students">
            <select class="erp-input w-40" name="class_id">
                <option value="">All classes</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <x-import-toolbar module="students" />
            @if (auth()->user()->hasPermission('students.manage'))
                <a class="erp-btn" href="{{ route('students.create') }}">Register student</a>
            @endif
        </div>
    </div>
    <x-bulk-bar module="students" :actions="[
        ['value' => 'activate', 'label' => 'Bulk activate', 'permission' => 'students.manage'],
        ['value' => 'deactivate', 'label' => 'Bulk deactivate', 'permission' => 'students.manage'],
        ['value' => 'export', 'label' => 'Bulk export', 'permission' => 'students.view'],
        ['value' => 'print', 'label' => 'Bulk print', 'permission' => 'students.view'],
        ['value' => 'notify', 'label' => 'Bulk notification', 'permission' => 'notices.manage'],
    ]" />
    <div class="erp-card overflow-hidden">
        <table class="erp-table">
            <thead>
                <tr>
                    <th><input type="checkbox" data-select-all></th>
                    <th>Admission</th><th>Name</th><th>Class</th><th>Parent</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($students as $student)
                <tr>
                    <td><input type="checkbox" data-row-select value="{{ $student->id }}"></td>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->fullName() }}</td>
                    <td>{{ $student->schoolClass?->name }} / {{ $student->section?->name }}</td>
                    <td>{{ $student->parentGuardian?->fullName() ?? '—' }}</td>
                    <td>{{ ucfirst($student->status) }}</td>
                    <td class="text-right">
                        @if (auth()->user()->hasRole(['super_admin', 'school_admin']))
                            <button class="erp-btn-secondary mb-2" type="button" data-reset-password
                                data-name="{{ $student->fullName() }}"
                                data-id="{{ $student->admission_no }}"
                                data-login="{{ $student->user?->email ?: $student->email }}"
                                data-action="{{ route('students.reset-password', $student) }}">Reset Password</button>
                        @endif
                        <x-action-menu :actions="[
                            ['label' => 'View Details', 'url' => route('students.show', $student), 'icon' => '👁'],
                            ['label' => 'Edit', 'url' => route('students.edit', $student), 'icon' => '✎', 'permission' => 'students.manage'],
                            ['label' => 'View Academic History', 'url' => route('students.show', $student).'#history', 'icon' => '🕘'],
                            ['label' => 'View Attendance', 'url' => route('students.show', $student).'#attendance', 'icon' => '📅'],
                            ['label' => 'View Fee Details', 'url' => route('students.show', $student).'#fees', 'icon' => '💳', 'permission' => 'fees.view'],
                            ['label' => 'View Examination Results', 'url' => route('students.show', $student).'#results', 'icon' => '📝', 'permission' => 'exams.view'],
                            ['label' => 'View Related Information', 'url' => route('students.show', $student).'#related', 'icon' => 'ℹ'],
                            ['label' => 'Print', 'url' => route('students.print', $student), 'icon' => '🖨', 'target' => '_blank'],
                            ['label' => 'Archive', 'url' => route('students.archive', $student), 'method' => 'POST', 'icon' => '📦', 'permission' => 'students.manage', 'danger' => true, 'confirm' => 'Archive this student? Academic and fee history will be preserved.', 'prompt' => 'Enter the archive reason', 'prompt_name' => 'notes'],
                            ['label' => 'Delete', 'url' => route('students.destroy', $student), 'method' => 'DELETE', 'icon' => '🗑', 'show' => auth()->user()->hasRole(['super_admin', 'school_admin']), 'danger' => true, 'confirm' => 'Delete '.$student->fullName().'? Attendance ('.$student->attendances_count.'), fees ('.$student->invoices_count.'), examination marks ('.$student->marks_count.'), results ('.$student->results_count.'), and certificates ('.$student->certificates_count.') will be retained. The student login will be disabled. This cannot be undone from the student list.'],
                        ]" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No students found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $students->links() }}</div>
    @include('students.partials.password-reset-modal')
@endsection
