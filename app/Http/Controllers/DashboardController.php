<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\Examination;
use App\Models\FeeInvoice;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\FinancialSummaryService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $session = AcademicSession::current();
        $today = now()->toDateString();
        $isPortalUser = $user->hasRole(['student', 'parent']);

        $attendanceToday = Attendance::query()->whereDate('attendance_date', $today);
        $present = (clone $attendanceToday)->where('status', 'present')->count();
        $marked = (clone $attendanceToday)->count();

        $feeCollected = FeeInvoice::query()->sum('paid_amount');
        $feePending = FeeInvoice::query()->selectRaw('COALESCE(SUM(total_amount - paid_amount),0) as pending')->value('pending');

        $stats = [
            'students' => Student::query()->where('status', 'active')->count(),
            'teachers' => Teacher::query()->where('status', 'active')->count(),
            'parents' => ParentGuardian::query()->where(function ($query) {
                $query->where('status', 'active')->orWhereNull('status');
            })->count(),
            'classes' => SchoolClass::query()->count(),
            'sections' => Section::query()->count(),
            'attendance_present' => $present,
            'attendance_marked' => $marked,
            'fee_collected' => $feeCollected,
            'fee_pending' => $feePending,
            'results' => ExamResult::query()->count(),
        ];

        $portal = null;
        if ($isPortalUser) {
            $students = $user->student
                ? collect([$user->student])
                : ($user->parentGuardian?->students ?? collect());
            $studentIds = $students->pluck('id');

            $portal = [
                'students' => $students->count(),
                'attendance_present' => Attendance::query()->whereIn('student_id', $studentIds)->whereDate('attendance_date', $today)->where('status', 'present')->count(),
                'attendance_marked' => Attendance::query()->whereIn('student_id', $studentIds)->whereDate('attendance_date', $today)->count(),
                'fee_pending' => FeeInvoice::query()->whereIn('student_id', $studentIds)->selectRaw('COALESCE(SUM(total_amount - paid_amount),0) as pending')->value('pending'),
                'results' => ExamResult::query()->whereIn('student_id', $studentIds)->where('status', 'published')->count(),
                'homework' => $students->isEmpty() ? 0 : Homework::query()
                    ->where(function ($query) use ($students) {
                        foreach ($students as $student) {
                            $query->orWhere(function ($inner) use ($student) {
                                $inner->where('school_class_id', $student->school_class_id)
                                    ->where('section_id', $student->section_id);
                            });
                        }
                    })
                    ->whereDate('due_date', '>=', $today)
                    ->count(),
            ];
        }

        $finance = null;
        if (! $isPortalUser && ($user->hasPermission('reports.view') || $user->hasPermission('accounting.manage') || $user->hasPermission('fees.manage'))) {
            $finance = app(FinancialSummaryService::class)->summary();
        }

        $onlineExams = collect();
        if ($user->hasRole('student') && $user->student) {
            $onlineExams = OnlineExam::query()
                ->with('subject')
                ->eligibleForStudent($user->student)
                ->latest('exam_date')
                ->limit(8)
                ->get();
        }

        return view('dashboard.index', [
            'stats' => $stats,
            'portal' => $portal,
            'finance' => $finance,
            'isPortalUser' => $isPortalUser,
            'session' => $session,
            'activities' => $isPortalUser ? collect() : ActivityLog::query()->with('user')->latest()->limit(8)->get(),
            'notices' => Notice::query()->visible()->latest()->limit(5)->get(),
            'upcomingExams' => Examination::query()
                ->whereDate('start_date', '>=', $today)
                ->orderBy('start_date')
                ->limit(5)
                ->get(),
            'onlineExams' => $onlineExams,
            'role' => $user->role?->slug,
        ]);
    }
}
