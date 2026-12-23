<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schoolId = DB::table('schools')->orderBy('id')->value('id');

        foreach ($this->tablesNeedingSchoolId() as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'school_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unsignedBigInteger('school_id')->nullable()->index();
                });
            }
        }

        foreach ($this->parentBackfills() as $table => [$parent, $foreignKey]) {
            if (! Schema::hasTable($table) || ! Schema::hasTable($parent) || ! Schema::hasColumn($table, 'school_id') || ! Schema::hasColumn($parent, 'school_id')) {
                continue;
            }

            $rows = DB::table($table)->whereNull('school_id')->whereNotNull($foreignKey)->get(['id', $foreignKey]);
            foreach ($rows as $row) {
                $parentSchoolId = DB::table($parent)->where('id', $row->{$foreignKey})->value('school_id');
                if ($parentSchoolId) {
                    DB::table($table)->where('id', $row->id)->update(['school_id' => $parentSchoolId]);
                }
            }
        }

        if ($schoolId) {
            foreach ($this->tablesNeedingSchoolId() as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'school_id')) {
                    continue;
                }
                $query = DB::table($table)->whereNull('school_id');
                if ($table === 'users') {
                    $superRoleId = DB::table('roles')->where('slug', 'super_admin')->value('id');
                    $query->where(function ($inner) use ($superRoleId) {
                        $inner->whereNull('role_id')->orWhere('role_id', '!=', $superRoleId);
                    });
                }
                $query->update(['school_id' => $schoolId]);
            }
        }

        foreach ($this->schoolUniqueColumns() as $table => $columns) {
            foreach ($columns as $column) {
                $this->replaceUniqueWithSchoolScope($table, $column);
            }
        }
    }

    public function down(): void
    {
        // Isolation columns stay in place so existing records remain intact.
    }

    private function tablesNeedingSchoolId(): array
    {
        return [
            'users', 'academic_sessions', 'school_settings', 'school_classes', 'sections', 'subjects',
            'teachers', 'parent_guardians', 'students', 'attendances', 'staff_attendances',
            'fee_types', 'fee_structures', 'fee_invoices', 'fee_invoice_items', 'fee_payments', 'fee_reminders',
            'examinations', 'examination_subjects', 'marks', 'exam_results', 'grades',
            'notices', 'homeworks', 'homework_submissions', 'timetable_slots',
            'student_documents', 'student_histories', 'class_sections', 'class_subject',
            'activity_logs', 'import_batches', 'import_rows',
            'question_banks', 'question_bank_options', 'online_exams', 'online_exam_questions', 'online_exam_options',
            'online_exam_attempts', 'online_exam_answers', 'online_exam_results',
            'lesson_plans', 'generated_reports', 'ai_settings', 'ai_conversations', 'ai_messages', 'ai_usage_logs', 'ai_evaluations',
            'whatsapp_settings', 'whatsapp_messages',
            'admission_applications', 'admission_documents', 'admission_histories',
            'transport_vehicles', 'transport_staff', 'transport_routes', 'transport_stops', 'transport_assignments',
            'transport_fee_records', 'transport_maintenances', 'transport_fuel_expenses', 'transport_documents', 'transport_attendances',
            'library_categories', 'library_authors', 'library_publishers', 'library_books', 'library_loans', 'library_reservations', 'library_incidents',
            'inventory_categories', 'inventory_locations', 'inventory_suppliers', 'inventory_items', 'inventory_movements',
            'purchase_orders', 'purchase_order_items', 'assets', 'asset_maintenances',
            'hr_departments', 'hr_designations', 'hr_employees', 'hr_employee_documents', 'hr_employment_histories',
            'hr_attendances', 'hr_leave_applications', 'hr_salary_structures', 'hr_payrolls', 'hr_salary_payments', 'hr_performance_records',
            'payment_transactions', 'payment_refunds',
            'communication_threads', 'communication_messages', 'meeting_requests',
            'discipline_categories', 'discipline_incidents', 'discipline_rewards',
            'school_events', 'school_event_registrations', 'certificate_templates', 'issued_certificates', 'managed_documents',
            'financial_years', 'account_categories', 'accounts', 'journals', 'journal_lines',
            'branches', 'student_qr_tokens', 'biometric_devices', 'biometric_logs', 'sms_templates', 'sms_messages',
        ];
    }

    private function parentBackfills(): array
    {
        return [
            'fee_invoice_items' => ['fee_invoices', 'fee_invoice_id'],
            'fee_payments' => ['fee_invoices', 'fee_invoice_id'],
            'examination_subjects' => ['examinations', 'examination_id'],
            'marks' => ['examination_subjects', 'examination_subject_id'],
            'exam_results' => ['examinations', 'examination_id'],
            'homework_submissions' => ['homeworks', 'homework_id'],
            'student_documents' => ['students', 'student_id'],
            'student_histories' => ['students', 'student_id'],
            'admission_documents' => ['admission_applications', 'admission_application_id'],
            'admission_histories' => ['admission_applications', 'admission_application_id'],
            'transport_stops' => ['transport_routes', 'transport_route_id'],
            'transport_assignments' => ['students', 'student_id'],
            'transport_fee_records' => ['students', 'student_id'],
            'transport_maintenances' => ['transport_vehicles', 'transport_vehicle_id'],
            'transport_fuel_expenses' => ['transport_vehicles', 'transport_vehicle_id'],
            'transport_documents' => ['transport_vehicles', 'transport_vehicle_id'],
            'transport_attendances' => ['students', 'student_id'],
            'library_loans' => ['library_books', 'library_book_id'],
            'library_reservations' => ['library_books', 'library_book_id'],
            'library_incidents' => ['library_books', 'library_book_id'],
            'inventory_movements' => ['inventory_items', 'inventory_item_id'],
            'purchase_order_items' => ['purchase_orders', 'purchase_order_id'],
            'asset_maintenances' => ['assets', 'asset_id'],
            'hr_designations' => ['hr_departments', 'hr_department_id'],
            'hr_employee_documents' => ['hr_employees', 'hr_employee_id'],
            'hr_employment_histories' => ['hr_employees', 'hr_employee_id'],
            'hr_attendances' => ['hr_employees', 'hr_employee_id'],
            'hr_leave_applications' => ['hr_employees', 'hr_employee_id'],
            'hr_salary_structures' => ['hr_employees', 'hr_employee_id'],
            'hr_payrolls' => ['hr_employees', 'hr_employee_id'],
            'hr_salary_payments' => ['hr_payrolls', 'hr_payroll_id'],
            'hr_performance_records' => ['hr_employees', 'hr_employee_id'],
            'payment_refunds' => ['payment_transactions', 'payment_transaction_id'],
            'communication_messages' => ['communication_threads', 'communication_thread_id'],
            'meeting_requests' => ['students', 'student_id'],
            'discipline_rewards' => ['students', 'student_id'],
            'school_event_registrations' => ['school_events', 'school_event_id'],
            'issued_certificates' => ['students', 'student_id'],
            'journal_lines' => ['journals', 'journal_id'],
            'student_qr_tokens' => ['students', 'student_id'],
            'biometric_logs' => ['biometric_devices', 'biometric_device_id'],
            'class_sections' => ['school_classes', 'school_class_id'],
            'class_subject' => ['school_classes', 'school_class_id'],
            'import_rows' => ['import_batches', 'import_batch_id'],
            'question_bank_options' => ['question_banks', 'question_bank_id'],
            'online_exam_questions' => ['online_exams', 'online_exam_id'],
            'online_exam_attempts' => ['online_exams', 'online_exam_id'],
            'online_exam_results' => ['online_exams', 'online_exam_id'],
        ];
    }

    private function schoolUniqueColumns(): array
    {
        return [
            'students' => ['admission_no'],
            'teachers' => ['employee_id', 'email'],
            'parent_guardians' => ['email'],
            'subjects' => ['code'],
            'sections' => ['name'],
            'fee_types' => ['code'],
            'library_categories' => ['name'],
            'library_authors' => ['name'],
            'library_publishers' => ['name'],
            'inventory_categories' => ['name'],
            'inventory_locations' => ['name'],
            'inventory_items' => ['sku'],
            'assets' => ['asset_tag'],
            'hr_departments' => ['name'],
            'hr_employees' => ['employee_no'],
            'transport_vehicles' => ['registration_no'],
            'accounts' => ['code'],
            'account_categories' => ['name'],
            'financial_years' => ['name'],
            'branches' => ['code'],
            'discipline_categories' => ['name'],
            'sms_templates' => ['name'],
            'biometric_devices' => ['device_code'],
            'purchase_orders' => ['po_no'],
        ];
    }

    private function replaceUniqueWithSchoolScope(string $table, string $column): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || ! Schema::hasColumn($table, 'school_id')) {
            return;
        }

        foreach (Schema::getIndexes($table) as $index) {
            if (($index['unique'] ?? false) && ($index['columns'] ?? []) === [$column]) {
                Schema::table($table, function (Blueprint $blueprint) use ($index) {
                    $blueprint->dropUnique($index['name']);
                });
            }
        }

        $hasComposite = collect(Schema::getIndexes($table))->contains(
            fn (array $index) => ($index['unique'] ?? false) && ($index['columns'] ?? []) === ['school_id', $column]
        );

        if (! $hasComposite) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->unique(['school_id', $column]);
            });
        }
    }
};
