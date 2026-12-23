<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Salary slip</title></head>
<body>
    <h1>Salary slip</h1>
    <p>{{ $payroll->employee?->fullName() }} · {{ $payroll->employee?->employee_no }}</p>
    <p>{{ $payroll->employee?->department?->name }} · {{ $payroll->employee?->designation?->name }}</p>
    <p>Month: {{ $payroll->salary_month }}</p>
    <p>Basic: {{ number_format($payroll->basic_salary, 2) }}</p>
    <p>Allowances: {{ number_format($payroll->allowances, 2) }}</p>
    <p>Deductions: {{ number_format($payroll->deductions, 2) }}</p>
    <p><strong>Net salary: {{ number_format($payroll->net_salary, 2) }}</strong></p>
    <p>Status: {{ ucfirst($payroll->status) }}</p>
</body>
</html>
