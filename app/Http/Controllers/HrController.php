<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\HrDepartment;
use App\Models\HrDesignation;
use App\Models\HrEmployee;
use App\Models\HrLeaveApplication;
use App\Models\HrPayroll;
use App\Models\HrSalaryStructure;
use App\Models\Teacher;
use App\Services\PayrollService;
use App\Support\SchoolUnique;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class HrController extends Controller
{
    public function __construct(private PayrollService $payroll)
    {
    }

    public function index(Request $request): View
    {
        $employees = HrEmployee::query()
            ->with(['department', 'designation', 'salaryStructure'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('employee_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('hr.index', [
            'employees' => $employees,
            'employeeOptions' => HrEmployee::query()->where('status', 'active')->orderBy('first_name')->get(),
            'departments' => HrDepartment::query()->orderBy('name')->get(),
            'designations' => HrDesignation::query()->with('department')->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'leaves' => HrLeaveApplication::query()->with('employee')->latest()->limit(15)->get(),
            'payrolls' => HrPayroll::query()->with('employee')->latest()->paginate(15, ['*'], 'payrolls'),
        ]);
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        HrDepartment::query()->create($request->validate(['name' => ['required', 'string', 'max:100', SchoolUnique::rule('hr_departments', 'name')]]));

        return back()->with('success', 'Department saved.');
    }

    public function storeDesignation(Request $request): RedirectResponse
    {
        HrDesignation::query()->create($request->validate([
            'hr_department_id' => ['nullable', 'exists:hr_departments,id'],
            'name' => ['required', 'string', 'max:100'],
        ]));

        return back()->with('success', 'Designation saved.');
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_no' => ['required', 'string', 'max:40', SchoolUnique::rule('hr_employees', 'employee_no')],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'joining_date' => ['nullable', 'date'],
            'hr_department_id' => ['nullable', 'exists:hr_departments,id'],
            'hr_designation_id' => ['nullable', 'exists:hr_designations,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);
        $employee = HrEmployee::query()->create($data + ['status' => 'active']);
        DB::table('hr_employment_histories')->insert([
            'hr_employee_id' => $employee->id,
            'event' => 'joined',
            'notes' => 'Employee registered',
            'effective_on' => $data['joining_date'] ?? now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ActivityLog::record('hr.employee', 'Registered employee '.$employee->employee_no);

        return back()->with('success', 'Employee saved.');
    }

    public function storeSalary(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances' => ['required', 'numeric', 'min:0'],
            'deductions' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
        ]);
        HrSalaryStructure::query()->create($data);

        return back()->with('success', 'Salary structure saved.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'in:present,absent,leave,late'],
        ]);
        DB::table('hr_attendances')->updateOrInsert(
            ['hr_employee_id' => $data['hr_employee_id'], 'attendance_date' => $data['attendance_date']],
            ['status' => $data['status'], 'created_at' => now(), 'updated_at' => now()]
        );

        return back()->with('success', 'Staff attendance saved.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        HrLeaveApplication::query()->create($request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:255'],
        ]) + ['status' => 'pending']);

        return back()->with('success', 'Leave application submitted.');
    }

    public function reviewLeave(Request $request, HrLeaveApplication $leave): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $leave->update(['status' => $data['status'], 'reviewed_by' => auth()->id()]);

        return back()->with('success', 'Leave application '.$data['status'].'.');
    }

    public function generatePayroll(Request $request): RedirectResponse
    {
        $data = $request->validate(['salary_month' => ['required', 'date_format:Y-m']]);
        $created = $this->payroll->generate($data['salary_month']);

        return back()->with('success', $created.' payroll record(s) generated.');
    }

    public function approvePayroll(HrPayroll $payroll): RedirectResponse
    {
        try {
            $this->payroll->approve($payroll);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payroll approved.');
    }

    public function payPayroll(Request $request, HrPayroll $payroll): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $this->payroll->pay($payroll, (float) $data['amount'], $data['method'], $data['reference'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::record('hr.payroll_paid', 'Paid payroll '.$payroll->id);

        return back()->with('success', 'Salary payment recorded.');
    }

    public function slip(HrPayroll $payroll)
    {
        $payroll->load('employee.department', 'employee.designation', 'payments');

        return Pdf::loadView('hr.slip', compact('payroll'))->download('salary-slip-'.$payroll->id.'.pdf');
    }

    public function storePerformance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'period' => ['required', 'string', 'max:40'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        DB::table('hr_performance_records')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Performance record saved.');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_employee_id' => ['required', 'exists:hr_employees,id'],
            'title' => ['required', 'string', 'max:120'],
            'document' => ['required', 'file', 'max:4096'],
        ]);
        DB::table('hr_employee_documents')->insert([
            'hr_employee_id' => $data['hr_employee_id'],
            'title' => $data['title'],
            'file_path' => $request->file('document')->store('hr', 'local'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Employee document saved.');
    }

    public function report(): View
    {
        return view('hr.report', [
            'employees' => HrEmployee::query()->count(),
            'pendingLeaves' => HrLeaveApplication::query()->where('status', 'pending')->count(),
            'draftPayroll' => HrPayroll::query()->where('status', 'draft')->count(),
            'paidPayroll' => HrPayroll::query()->where('status', 'paid')->sum('net_salary'),
            'rows' => HrPayroll::query()->with('employee')->latest()->paginate(20),
        ]);
    }
}
