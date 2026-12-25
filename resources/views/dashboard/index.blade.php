@extends('layouts.app')

@section('title', 'Dashboard')
@section('eyebrow', $session?->name ?? 'Academic session')

@section('content')
    @if ($isPortalUser)
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('portal.profile') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Linked Students</p><p class="mt-2 text-3xl font-semibold">{{ $portal['students'] }}</p></a>
            <a href="{{ route('portal.attendance') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Today’s Attendance</p><p class="mt-2 text-3xl font-semibold">{{ $portal['attendance_present'] }} / {{ $portal['attendance_marked'] }}</p></a>
            <a href="{{ route('portal.fees') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Pending Fees</p><p class="mt-2 text-3xl font-semibold">{{ number_format((float) $portal['fee_pending'], 2) }}</p></a>
            <a href="{{ route('portal.results') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Published Results</p><p class="mt-2 text-3xl font-semibold">{{ $portal['results'] }}</p></a>
            <a href="{{ auth()->user()->hasRole('student') ? route('portal.homework') : route('homework.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Open Homework</p><p class="mt-2 text-3xl font-semibold">{{ $portal['homework'] }}</p></a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @if (auth()->user()->hasPermission('students.view'))
                <a href="{{ route('students.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Total Students</p><p class="mt-2 text-3xl font-semibold">{{ $stats['students'] }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('teachers.view'))
                <a href="{{ route('teachers.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Total Teachers</p><p class="mt-2 text-3xl font-semibold">{{ $stats['teachers'] }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('parents.view'))
                <a href="{{ route('parents.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Total Parents</p><p class="mt-2 text-3xl font-semibold">{{ $stats['parents'] }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('classes.manage'))
                <a href="{{ route('classes.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Total Classes</p><p class="mt-2 text-3xl font-semibold">{{ $stats['classes'] }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('attendance.view'))
                <a href="{{ auth()->user()->hasPermission('attendance.manage') ? route('attendance.index') : route('portal.attendance') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Today’s Attendance</p><p class="mt-2 text-3xl font-semibold">{{ $stats['attendance_present'] }} / {{ $stats['attendance_marked'] }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('fees.manage'))
                <a href="{{ route('fees.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Pending Fees</p><p class="mt-2 text-3xl font-semibold">{{ number_format($stats['fee_pending'], 2) }}</p></a>
                <a href="{{ route('fees.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Total Fee Collection</p><p class="mt-2 text-3xl font-semibold">{{ number_format($stats['fee_collected'], 2) }}</p></a>
            @endif
            @if (auth()->user()->hasPermission('exams.manage'))
                <a href="{{ route('exams.index') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Exam Results</p><p class="mt-2 text-3xl font-semibold">{{ $stats['results'] }}</p></a>
            @endif
            @if (auth()->user()->hasRole('super_admin'))
                <a href="{{ route('reports.teacher-attendance') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Teacher Attendance Report</p><p class="mt-2 text-lg font-semibold">Open complete report</p></a>
            @endif
            @if (! empty($finance))
                <a href="{{ route('accounting.reports') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Profit</p><p class="mt-2 text-3xl font-semibold">{{ number_format($finance['profit'], 2) }}</p></a>
                <a href="{{ route('accounting.reports') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Loss</p><p class="mt-2 text-3xl font-semibold">{{ number_format($finance['loss'], 2) }}</p></a>
                <a href="{{ route('accounting.reports') }}" class="erp-card erp-stat p-5"><p class="text-sm text-slate-500">Expenses</p><p class="mt-2 text-3xl font-semibold">{{ number_format($finance['expense'], 2) }}</p></a>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="erp-card p-5">
            <h3 class="font-semibold">Upcoming Examinations</h3>
            <div class="mt-4 space-y-3">
                @php $visibleOnlineExams = auth()->user()->hasRole('student') ? ($onlineExams ?? collect()) : collect(); @endphp
                @foreach ($visibleOnlineExams as $onlineExam)
                    <a href="{{ route('my-exams.show', $onlineExam) }}" class="block rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-sm font-medium">{{ $onlineExam->title }}</p>
                        <p class="text-xs text-slate-500">{{ $onlineExam->subject?->name }} · {{ $onlineExam->exam_date?->format('d M Y') }} · {{ $onlineExam->status === 'announced' ? 'Announced' : ($onlineExam->isOpenNow() ? 'Open' : ucfirst($onlineExam->status)) }}</p>
                    </a>
                @endforeach
                @forelse ($upcomingExams as $exam)
                    @php
                        $examUrl = auth()->user()->hasPermission('exams.manage')
                            ? route('exams.show', $exam)
                            : (auth()->user()->hasRole(['student', 'parent']) ? route('portal.results') : null);
                    @endphp
                    @if ($examUrl)
                        <a href="{{ $examUrl }}" class="block rounded-xl bg-slate-50 px-4 py-3">
                            <p class="text-sm font-medium">{{ $exam->name }}</p>
                            <p class="text-xs text-slate-500">{{ $exam->start_date?->format('d M Y') }} – {{ $exam->end_date?->format('d M Y') }}</p>
                        </a>
                    @else
                        <div class="rounded-xl bg-slate-50 px-4 py-3">
                            <p class="text-sm font-medium">{{ $exam->name }}</p>
                            <p class="text-xs text-slate-500">{{ $exam->start_date?->format('d M Y') }} – {{ $exam->end_date?->format('d M Y') }}</p>
                        </div>
                    @endif
                @empty
                    @if ($visibleOnlineExams->isEmpty())
                        <p class="text-sm text-slate-500">No upcoming examinations.</p>
                    @endif
                @endforelse
            </div>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Recent Notices</h3>
            <div class="mt-4 space-y-3">
                @forelse ($notices as $notice)
                    <a href="{{ route('notices.index') }}" class="block rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-sm font-medium">{{ $notice->title }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($notice->body, 140) }}</p>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">No published notices.</p>
                @endforelse
            </div>
        </div>
        <div class="erp-card p-5">
            <h3 class="font-semibold">Recent Activities</h3>
            <div class="mt-4 space-y-3">
                @forelse ($activities as $activity)
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-sm font-medium">{{ $activity->description }}</p>
                        <p class="text-xs text-slate-500">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ $isPortalUser ? 'Use the portal cards above to open your records.' : 'No activity recorded yet.' }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
