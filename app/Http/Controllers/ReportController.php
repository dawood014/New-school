<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', [
            'students' => Student::query()->where('status', 'active')->count(),
            'teachers' => Teacher::query()->where('status', 'active')->count(),
            'classes' => SchoolClass::query()->count(),
            'unpaid' => FeeInvoice::query()->whereIn('status', ['unpaid', 'partial'])->count(),
            'collected' => FeeInvoice::query()->sum('paid_amount'),
        ]);
    }

    public function students(): View
    {
        return view('reports.students', [
            'students' => Student::query()->with(['schoolClass', 'section', 'parentGuardian'])->orderBy('admission_no')->get(),
        ]);
    }

    public function attendance(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $rows = Attendance::query()
            ->selectRaw("student_id, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count, SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_count, COUNT(*) as total")
            ->whereBetween('attendance_date', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])
            ->groupBy('student_id')
            ->with('student.schoolClass')
            ->get();

        return view('reports.attendance', compact('rows', 'month'));
    }

    public function fees(Request $request): View
    {
        $invoices = FeeInvoice::query()
            ->with(['student.schoolClass', 'payments'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($student) use ($search) {
                            $student->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('admission_no', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->student_id, fn ($q, $id) => $q->where('student_id', $id))
            ->when($request->class_id, fn ($q, $id) => $q->whereHas('student', fn ($student) => $student->where('school_class_id', $id)))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->from, fn ($q, $from) => $q->whereDate('issue_date', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('issue_date', '<=', $to))
            ->latest()
            ->get();

        return view('reports.fees', [
            'invoices' => $invoices,
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'totals' => [
                'invoiced' => $invoices->sum('total_amount'),
                'paid' => $invoices->sum('paid_amount'),
                'balance' => $invoices->sum(fn ($invoice) => $invoice->balance()),
            ],
        ]);
    }

    public function exams(): View
    {
        return view('reports.exams', [
            'results' => ExamResult::query()->with(['student.schoolClass', 'examination'])->latest()->get(),
        ]);
    }

    public function exportStudents(): StreamedResponse
    {
        $students = Student::query()->with(['schoolClass', 'section'])->orderBy('admission_no')->get();

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Admission No', 'Name', 'Class', 'Section', 'Status']);
            foreach ($students as $student) {
                fputcsv($handle, [
                    $student->admission_no,
                    $student->fullName(),
                    $student->schoolClass?->name,
                    $student->section?->name,
                    $student->status,
                ]);
            }
            fclose($handle);
        }, 'students-report.csv');
    }
}
