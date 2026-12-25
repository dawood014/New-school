<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\HrDepartment;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Teacher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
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

    public function teacherAttendance(Request $request): View
    {
        $this->authorizeTeacherAttendanceReport($request);
        $filters = $this->teacherAttendanceFilters($request);
        $query = $this->teacherAttendanceQuery($filters);

        return view('reports.teacher-attendance', [
            'rows' => (clone $query)->paginate(25)->withQueryString(),
            'summary' => $this->teacherAttendanceSummary($filters, clone $query),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'departments' => HrDepartment::query()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function exportTeacherAttendance(Request $request): StreamedResponse
    {
        $this->authorizeTeacherAttendanceReport($request);
        $rows = $this->teacherAttendanceQuery($this->teacherAttendanceFilters($request))->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Teacher', 'Employee ID', 'Department', 'Date', 'Status', 'Check-in', 'Check-out', 'Remarks']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->teacher?->fullName(),
                    $row->teacher?->employee_id,
                    $row->teacher?->hrEmployee?->department?->name,
                    optional($row->attendance_date)->format('Y-m-d'),
                    $row->status,
                    $row->check_in ? substr((string) $row->check_in, 0, 5) : '',
                    $row->check_out ? substr((string) $row->check_out, 0, 5) : '',
                    $row->remarks,
                ]);
            }
            fclose($handle);
        }, 'teacher-attendance-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function teacherAttendancePdf(Request $request): Response
    {
        $this->authorizeTeacherAttendanceReport($request);
        $rows = $this->teacherAttendanceQuery($this->teacherAttendanceFilters($request))->get();

        return Pdf::loadView('reports.teacher-attendance-pdf', compact('rows'))->download('teacher-attendance-report.pdf');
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

    private function authorizeTeacherAttendanceReport(Request $request): void
    {
        abort_if($request->user()->hasRole('teacher'), 403, 'Teachers can only view their own attendance from My Attendance.');
        abort_unless($request->user()->hasRole(['super_admin', 'school_admin', 'principal']), 403);
    }

    private function teacherAttendanceFilters(Request $request): array
    {
        return [
            'date' => $request->input('date'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'teacher_id' => $request->input('teacher_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];
    }

    private function teacherAttendanceQuery(array $filters)
    {
        return StaffAttendance::query()
            ->with(['teacher.hrEmployee.department'])
            ->when($filters['date'], fn ($query, $date) => $query->whereDate('attendance_date', $date))
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('attendance_date', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('attendance_date', '<=', $to))
            ->when($filters['teacher_id'], fn ($query, $id) => $query->where('teacher_id', $id))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['department_id'], function ($query, $departmentId) {
                $query->whereHas('teacher.hrEmployee', fn ($employee) => $employee->where('hr_department_id', $departmentId));
            })
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('remarks', 'like', "%{$search}%")
                        ->orWhereHas('teacher', function ($teacher) use ($search) {
                            $teacher->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('employee_id', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('attendance_date')
            ->orderBy('teacher_id');
    }

    private function teacherAttendanceSummary(array $filters, $query): array
    {
        $teacherQuery = Teacher::query()->where('status', 'active')
            ->when($filters['teacher_id'], fn ($builder, $id) => $builder->where('id', $id))
            ->when($filters['department_id'], function ($builder, $departmentId) {
                $builder->whereHas('hrEmployee', fn ($employee) => $employee->where('hr_department_id', $departmentId));
            });

        return [
            'teachers' => $teacherQuery->count(),
            'present' => (clone $query)->where('status', 'present')->count(),
            'absent' => (clone $query)->where('status', 'absent')->count(),
            'late' => (clone $query)->where('status', 'late')->count(),
            'leave' => (clone $query)->where('status', 'leave')->count(),
        ];
    }
}
