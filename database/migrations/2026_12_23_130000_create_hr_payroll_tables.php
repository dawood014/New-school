<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_departments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('hr_designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['hr_department_id', 'name']);
        });

        Schema::create('hr_employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('hr_department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('hr_designation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_no')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('joining_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('hr_employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->timestamps();
        });

        Schema::create('hr_employment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->string('event');
            $table->string('notes')->nullable();
            $table->date('effective_on');
            $table->timestamps();
        });

        Schema::create('hr_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status');
            $table->timestamps();
            $table->unique(['hr_employee_id', 'attendance_date']);
        });

        Schema::create('hr_leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_salary_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('allowances', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->date('effective_from');
            $table->timestamps();
        });

        Schema::create('hr_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->string('salary_month');
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('allowances', 12, 2);
            $table->decimal('deductions', 12, 2);
            $table->decimal('net_salary', 12, 2);
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->unique(['hr_employee_id', 'salary_month']);
        });

        Schema::create('hr_salary_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_payroll_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('method')->default('bank');
            $table->string('reference')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_performance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_employee_id')->constrained()->cascadeOnDelete();
            $table->string('period');
            $table->unsignedTinyInteger('rating');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_performance_records');
        Schema::dropIfExists('hr_salary_payments');
        Schema::dropIfExists('hr_payrolls');
        Schema::dropIfExists('hr_salary_structures');
        Schema::dropIfExists('hr_leave_applications');
        Schema::dropIfExists('hr_attendances');
        Schema::dropIfExists('hr_employment_histories');
        Schema::dropIfExists('hr_employee_documents');
        Schema::dropIfExists('hr_employees');
        Schema::dropIfExists('hr_designations');
        Schema::dropIfExists('hr_departments');
    }
};
