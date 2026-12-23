@extends('layouts.app')
@section('title', 'HR & Payroll')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search employees">
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <a class="erp-btn-secondary" href="{{ route('hr.report') }}">HR report</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('hr.departments.store') }}" class="erp-card grid gap-3 p-5">@csrf<h3 class="font-semibold">Department</h3><input class="erp-input" name="name" required><button class="erp-btn">Save department</button></form>
        <form method="POST" action="{{ route('hr.designations.store') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Designation</h3>
            <select class="erp-input" name="hr_department_id"><option value="">Department</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
            <input class="erp-input" name="name" required>
            <button class="erp-btn">Save designation</button>
        </form>
        <form method="POST" action="{{ route('hr.employees.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Register employee</h3>
            <input class="erp-input" name="employee_no" placeholder="Employee no" required>
            <input class="erp-input" name="first_name" placeholder="First name" required>
            <input class="erp-input" name="last_name" placeholder="Last name" required>
            <input class="erp-input" name="email" placeholder="Email">
            <input class="erp-input" name="phone" placeholder="Phone">
            <input class="erp-input" type="date" name="joining_date">
            <select class="erp-input" name="hr_department_id"><option value="">Department</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
            <select class="erp-input" name="hr_designation_id"><option value="">Designation</option>@foreach ($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }}</option>@endforeach</select>
            <select class="erp-input md:col-span-2" name="teacher_id"><option value="">Link teacher record</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->fullName() }}</option>@endforeach</select>
            <button class="erp-btn md:col-span-2">Save employee</button>
        </form>
        <form method="POST" action="{{ route('hr.salary.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Salary structure</h3>
            <select class="erp-input md:col-span-2" name="hr_employee_id" required><option value="">Employee</option>@foreach ($employeeOptions as $employee)<option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>@endforeach</select>
            <input class="erp-input" type="number" step="0.01" name="basic_salary" placeholder="Basic salary" required>
            <input class="erp-input" type="number" step="0.01" name="allowances" value="0" required>
            <input class="erp-input" type="number" step="0.01" name="deductions" value="0" required>
            <input class="erp-input" type="date" name="effective_from" value="{{ now()->toDateString() }}" required>
            <button class="erp-btn md:col-span-2">Save salary</button>
        </form>
        <form method="POST" action="{{ route('hr.attendance.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Staff attendance</h3>
            <select class="erp-input" name="hr_employee_id" required><option value="">Employee</option>@foreach ($employeeOptions as $employee)<option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="attendance_date" value="{{ now()->toDateString() }}" required>
            <select class="erp-input" name="status"><option value="present">Present</option><option value="absent">Absent</option><option value="leave">Leave</option><option value="late">Late</option></select>
            <button class="erp-btn">Save attendance</button>
        </form>
        <form method="POST" action="{{ route('hr.leaves.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Leave application</h3>
            <select class="erp-input md:col-span-2" name="hr_employee_id" required><option value="">Employee</option>@foreach ($employeeOptions as $employee)<option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="starts_on" required>
            <input class="erp-input" type="date" name="ends_on" required>
            <input class="erp-input md:col-span-2" name="reason" required>
            <button class="erp-btn md:col-span-2">Submit leave</button>
        </form>
        <form method="POST" action="{{ route('hr.payroll.generate') }}" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Generate monthly payroll</h3>
            <input class="erp-input" type="month" name="salary_month" value="{{ now()->format('Y-m') }}" required>
            <button class="erp-btn">Generate payroll</button>
        </form>
        <form method="POST" action="{{ route('hr.performance.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf<h3 class="md:col-span-2 font-semibold">Performance record</h3>
            <select class="erp-input" name="hr_employee_id" required><option value="">Employee</option>@foreach ($employeeOptions as $employee)<option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>@endforeach</select>
            <input class="erp-input" name="period" placeholder="Period" required>
            <input class="erp-input" type="number" min="1" max="5" name="rating" required>
            <input class="erp-input" name="notes" placeholder="Notes">
            <button class="erp-btn md:col-span-2">Save performance</button>
        </form>
        <form method="POST" action="{{ route('hr.documents.store') }}" enctype="multipart/form-data" class="erp-card grid gap-3 p-5">
            @csrf<h3 class="font-semibold">Employee document</h3>
            <select class="erp-input" name="hr_employee_id" required><option value="">Employee</option>@foreach ($employeeOptions as $employee)<option value="{{ $employee->id }}">{{ $employee->fullName() }}</option>@endforeach</select>
            <input class="erp-input" name="title" placeholder="Document title" required>
            <input class="erp-input" type="file" name="document" required>
            <button class="erp-btn">Upload document</button>
        </form>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Employee</th><th>Department</th><th>Designation</th><th>Salary</th></tr></thead>
            <tbody>
            @forelse ($employees as $employee)
                <tr><td>{{ $employee->employee_no }} · {{ $employee->fullName() }}</td><td>{{ $employee->department?->name ?: '—' }}</td><td>{{ $employee->designation?->name ?: '—' }}</td><td>{{ $employee->salaryStructure ? number_format($employee->salaryStructure->basic_salary, 2) : '—' }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No employees registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $employees->links() }}</div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Employee</th><th>Dates</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($leaves as $leave)
                <tr>
                    <td>{{ $leave->employee?->fullName() }}</td>
                    <td>{{ $leave->starts_on->format('d M Y') }} – {{ $leave->ends_on->format('d M Y') }}</td>
                    <td>{{ ucfirst($leave->status) }}</td>
                    <td class="text-right">
                        @if ($leave->status === 'pending')
                            <form method="POST" action="{{ route('hr.leaves.review', $leave) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="erp-btn-secondary">Approve</button></form>
                            <form method="POST" action="{{ route('hr.leaves.review', $leave) }}" class="inline">@csrf<input type="hidden" name="status" value="rejected"><button class="erp-btn-secondary">Reject</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No leave applications.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Employee</th><th>Month</th><th>Net</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($payrolls as $payroll)
                <tr>
                    <td>{{ $payroll->employee?->fullName() }}</td>
                    <td>{{ $payroll->salary_month }}</td>
                    <td>{{ number_format($payroll->net_salary, 2) }}</td>
                    <td>{{ ucfirst($payroll->status) }}</td>
                    <td class="text-right">
                        @if ($payroll->status === 'draft')
                            <form method="POST" action="{{ route('hr.payroll.approve', $payroll) }}" class="inline">@csrf<button class="erp-btn-secondary">Approve</button></form>
                        @endif
                        @if ($payroll->status === 'approved')
                            <form method="POST" action="{{ route('hr.payroll.pay', $payroll) }}" class="inline">@csrf<input type="hidden" name="amount" value="{{ $payroll->net_salary }}"><input type="hidden" name="method" value="bank"><button class="erp-btn-secondary">Record payment</button></form>
                        @endif
                        <a class="erp-btn-secondary" href="{{ route('hr.payroll.slip', $payroll) }}">Salary slip</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No payroll records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payrolls->links() }}</div>
@endsection
