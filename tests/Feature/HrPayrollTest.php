<?php

namespace Tests\Feature;

use App\Models\HrEmployee;
use App\Models\HrPayroll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrPayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_payroll_generation_is_unique_and_payment_requires_approval(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)->post('/hr/employees', [
            'employee_no' => 'EMP-100',
            'first_name' => 'Amina',
            'last_name' => 'Shah',
            'joining_date' => now()->toDateString(),
        ])->assertRedirect();

        $employee = HrEmployee::query()->where('employee_no', 'EMP-100')->firstOrFail();

        $this->actingAs($admin)->post('/hr/salary', [
            'hr_employee_id' => $employee->id,
            'basic_salary' => 50000,
            'allowances' => 5000,
            'deductions' => 2000,
            'effective_from' => now()->toDateString(),
        ])->assertRedirect();

        $month = now()->format('Y-m');
        $this->actingAs($admin)->post('/hr/payroll/generate', ['salary_month' => $month])->assertRedirect();
        $this->actingAs($admin)->post('/hr/payroll/generate', ['salary_month' => $month])->assertRedirect();

        $this->assertSame(1, HrPayroll::query()->where('hr_employee_id', $employee->id)->where('salary_month', $month)->count());

        $payroll = HrPayroll::query()->where('hr_employee_id', $employee->id)->firstOrFail();
        $this->assertEquals(53000, (float) $payroll->net_salary);

        $this->actingAs($admin)->post('/hr/payroll/'.$payroll->id.'/pay', [
            'amount' => 53000,
            'method' => 'bank',
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($admin)->post('/hr/payroll/'.$payroll->id.'/approve')->assertRedirect();
        $this->actingAs($admin)->post('/hr/payroll/'.$payroll->id.'/pay', [
            'amount' => 53000,
            'method' => 'bank',
        ])->assertRedirect();

        $this->assertSame('paid', $payroll->fresh()->status);
    }
}
