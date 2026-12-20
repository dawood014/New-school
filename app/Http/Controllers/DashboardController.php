<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $session = AcademicSession::current();
        $today = now()->toDateString();

        $attendanceToday = Attendance::query()->whereDate('attendance_date', $today);
        $present = (clone $attendanceToday)->where('status', 'present')->count();
        $marked = (clone $attendanceToday)->count();

        $feeCollected = FeeInvoice::query()->sum('paid_amount');
        $feePending = FeeInvoice::query()->selectRaw('COALESCE(SUM(total_amount - paid_amount),0) as pending')->value('pending');

        $stats = [
            'students' => Student::query()->where('status', 'active')->count(),
            'teachers' => Teacher::query()->where('status', 'active')->count(),
            'classes' => SchoolClass::query()->count(),
            'sections' => Section::query()->count(),
            'attendance_present' => $present,
            'attendance_marked' => $marked,
            'fee_collected' => $feeCollected,
            'fee_pending' => $feePending,
            'results' => ExamResult::query()->count(),
        ];

        return view('dashboard.index', [
            'stats' => $stats,
            'session' => $session,
            'activities' => ActivityLog::query()->with('user')->latest()->limit(8)->get(),
            'notices' => Notice::query()->visible()->latest()->limit(5)->get(),
            'role' => $user->role?->slug,
        ]);
    }
}
