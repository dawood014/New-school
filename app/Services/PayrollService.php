<?php

namespace App\Services;

use App\Models\HrEmployee;
use App\Models\HrPayroll;
use App\Models\HrSalaryPayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PayrollService
{
    public function generate(string $salaryMonth): int
    {
        $created = 0;

        foreach (HrEmployee::query()->with('salaryStructure')->where('status', 'active')->get() as $employee) {
            $structure = $employee->salaryStructure;
            if (! $structure) {
                continue;
            }

            $payroll = HrPayroll::query()->firstOrCreate(
                ['hr_employee_id' => $employee->id, 'salary_month' => $salaryMonth],
                [
                    'basic_salary' => $structure->basic_salary,
                    'allowances' => $structure->allowances,
                    'deductions' => $structure->deductions,
                    'net_salary' => (float) $structure->basic_salary + (float) $structure->allowances - (float) $structure->deductions,
                    'status' => 'draft',
                ]
            );

            if ($payroll->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    public function approve(HrPayroll $payroll): void
    {
        if ($payroll->status !== 'draft') {
            throw new InvalidArgumentException('Only draft payroll can be approved.');
        }

        $payroll->update(['status' => 'approved']);
    }

    public function pay(HrPayroll $payroll, float $amount, string $method, ?string $reference = null): HrSalaryPayment
    {
        return DB::transaction(function () use ($payroll, $amount, $method, $reference) {
            $payroll = HrPayroll::query()->lockForUpdate()->findOrFail($payroll->id);
            if ($payroll->status !== 'approved') {
                throw new InvalidArgumentException('Payroll must be approved before payment.');
            }
            if (abs($amount - (float) $payroll->net_salary) > 0.009) {
                throw new InvalidArgumentException('Payment amount must match the net salary.');
            }

            $payment = $payroll->payments()->create([
                'amount' => $amount,
                'paid_on' => now()->toDateString(),
                'method' => $method,
                'reference' => $reference,
            ]);
            $payroll->update(['status' => 'paid']);

            return $payment;
        });
    }
}
