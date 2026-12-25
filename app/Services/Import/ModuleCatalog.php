<?php

namespace App\Services\Import;

use App\Models\User;

class ModuleCatalog
{
    public static function all(): array
    {
        return [
            'students' => [
                'label' => 'Students',
                'permission' => 'students.manage',
                'headings' => ['admission_no', 'first_name', 'last_name', 'student_name', 'gender', 'date_of_birth', 'class', 'section', 'phone', 'email', 'address', 'parent_phone', 'roll_no', 'status'],
                'required' => ['admission_no', 'class', 'section'],
                'examples' => [
                    ['ST001', 'Ali', 'Khan', 'Ali Khan', 'male', '2012-05-10', 'Grade 5', 'A', '03001234567', 'ali.khan@example.com', 'Peshawar', '03007654321', '1', 'active'],
                    ['ST002', 'Ahmed', 'Khan', 'Ahmed Khan', 'male', '2013-02-15', 'Grade 6', 'B', '03001234568', 'ahmed.khan@example.com', 'Peshawar', '03007654322', '2', 'active'],
                ],
                'instructions' => [
                    'Required: admission_no, class, section, and either student_name or first_name + last_name.',
                    'Class and section must already exist. The importer never creates missing classes or sections.',
                    'Dates must use YYYY-MM-DD. Gender: male, female, or other. Status: active, transferred, withdrawn, or graduated.',
                    'parent_phone links an existing parent when a matching phone is found.',
                ],
            ],
            'teachers' => [
                'label' => 'Teachers',
                'permission' => 'teachers.manage',
                'headings' => ['employee_id', 'first_name', 'last_name', 'email', 'phone', 'gender', 'qualification', 'specialization', 'joining_date', 'status'],
                'required' => ['employee_id', 'first_name', 'last_name', 'email'],
                'examples' => [
                    ['T001', 'Ayesha', 'Khan', 'ayesha.import@example.com', '03001112222', 'female', 'MEd', 'Mathematics', '2024-04-01', 'active'],
                ],
                'instructions' => [
                    'Required: employee_id, first_name, last_name, email.',
                    'Email and employee_id must be unique. Status: active or inactive.',
                ],
            ],
            'staff' => [
                'label' => 'Staff',
                'permission' => 'teachers.manage',
                'headings' => ['employee_id', 'first_name', 'last_name', 'email', 'phone', 'gender', 'qualification', 'specialization', 'joining_date', 'status'],
                'required' => ['employee_id', 'first_name', 'last_name', 'email'],
                'examples' => [
                    ['S001', 'Nadia', 'Shah', 'nadia.staff@example.com', '03003334444', 'female', 'BA', 'Administration', '2024-04-01', 'active'],
                ],
                'instructions' => [
                    'Staff records are stored with teacher/staff profiles used by attendance and timetable.',
                    'Required: employee_id, first_name, last_name, email.',
                ],
            ],
            'parents' => [
                'label' => 'Parents',
                'permission' => 'parents.manage',
                'headings' => ['first_name', 'last_name', 'phone', 'email', 'relation', 'occupation', 'address', 'status'],
                'required' => ['first_name', 'last_name', 'phone', 'relation'],
                'examples' => [
                    ['Imran', 'Khan', '03007654321', 'imran.khan@example.com', 'father', 'Business', 'Peshawar', 'active'],
                ],
                'instructions' => [
                    'Required: first_name, last_name, phone, relation.',
                    'Relation: father, mother, or guardian. Email must be unique when provided.',
                ],
            ],
            'classes' => [
                'label' => 'Classes',
                'permission' => 'classes.manage',
                'headings' => ['name', 'numeric_order', 'description', 'status'],
                'required' => ['name'],
                'examples' => [
                    ['Grade 7', '7', 'Middle school class', 'active'],
                ],
                'instructions' => [
                    'Required: name. Status: active or inactive. Existing class names are treated as duplicates.',
                ],
            ],
            'sections' => [
                'label' => 'Sections',
                'permission' => 'classes.manage',
                'headings' => ['name', 'class'],
                'required' => ['name'],
                'examples' => [
                    ['C', 'Grade 5'],
                ],
                'instructions' => [
                    'Required: name. Optional class assigns the section to an existing class. Classes are never created automatically.',
                ],
            ],
            'subjects' => [
                'label' => 'Subjects',
                'permission' => 'subjects.manage',
                'headings' => ['code', 'name', 'type', 'class'],
                'required' => ['code', 'name'],
                'examples' => [
                    ['SCI', 'Science', 'core', 'Grade 5'],
                ],
                'instructions' => [
                    'Required: code, name. Type: core or elective. Optional class assigns the subject to an existing class.',
                ],
            ],
            'fees' => [
                'label' => 'Student Fees',
                'permission' => 'fees.manage',
                'headings' => ['admission_no', 'billing_month', 'amount', 'due_date', 'discount', 'scholarship', 'notes'],
                'required' => ['admission_no', 'billing_month', 'amount'],
                'examples' => [
                    ['ST001', '2026-12', '2500', '2026-12-10', '0', '0', 'December tuition'],
                ],
                'instructions' => [
                    'Creates a fee invoice for an existing student. billing_month must be YYYY-MM.',
                    'Existing invoices for the same student and month are duplicates and are never overwritten silently.',
                ],
            ],
            'payments' => [
                'label' => 'Fee Payments',
                'permission' => 'fees.manage',
                'headings' => ['invoice_no', 'amount', 'payment_date', 'method', 'notes'],
                'required' => ['invoice_no', 'amount'],
                'examples' => [
                    ['INV-EXAMPLE', '1000', '2026-12-05', 'cash', 'Partial payment'],
                ],
                'instructions' => [
                    'Payments are verified against the remaining invoice balance. Amounts above the balance are rejected.',
                    'Method: cash, bank, card, or online. Existing receipt numbers are treated as duplicates.',
                ],
            ],
            'attendance' => [
                'label' => 'Attendance',
                'permission' => 'attendance.manage',
                'headings' => ['admission_no', 'attendance_date', 'status', 'remarks'],
                'required' => ['admission_no', 'attendance_date', 'status'],
                'examples' => [
                    ['ST001', '2026-12-21', 'present', ''],
                ],
                'instructions' => [
                    'Required: admission_no, attendance_date, status. Status: present, absent, late, or leave.',
                    'A student can have only one attendance record per date.',
                ],
            ],
            'questions' => [
                'label' => 'Examination Questions',
                'permission' => 'online_exams.manage',
                'headings' => ['class', 'subject', 'type', 'question_text', 'marks', 'correct_answer', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'difficulty', 'topic', 'explanation'],
                'required' => ['class', 'subject', 'type', 'question_text'],
                'examples' => [
                    ['Grade 5', 'Mathematics', 'mcq', 'What is 2 + 2?', '1', '4', '3', '4', '5', '6', 'B', 'easy', 'Addition', 'Two plus two equals four.'],
                ],
                'instructions' => [
                    'Imported questions are saved to the question bank as drafts for Examination Controller review.',
                    'MCQ rows must include option_a, option_b, option_c, option_d, and a correct option or matching answer.',
                    'Type: mcq, true_false, short, long, fill_blank. Class and subject must already exist.',
                ],
            ],
            'question_bank' => [
                'label' => 'Question Bank',
                'permission' => 'ai.teacher',
                'headings' => ['class', 'subject', 'type', 'question_text', 'marks', 'correct_answer', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'difficulty', 'topic', 'explanation'],
                'required' => ['class', 'subject', 'type', 'question_text'],
                'examples' => [
                    ['Grade 5', 'Mathematics', 'mcq', 'What is 5 + 7?', '1', '12', '10', '12', '13', '14', 'B', 'easy', 'Addition', 'Five plus seven equals twelve.'],
                ],
                'instructions' => [
                    'Questions are imported as drafts. Submit them to the Examination Controller before official examinations.',
                    'MCQ rows must include option_a, option_b, option_c, option_d, and a correct option or matching answer.',
                    'Class and subject must already exist.',
                ],
            ],
            'timetable' => [
                'label' => 'Timetable',
                'permission' => 'timetable.manage',
                'headings' => ['class', 'section', 'subject', 'teacher_email', 'day', 'start_time', 'end_time', 'room'],
                'required' => ['class', 'section', 'subject', 'day', 'start_time', 'end_time'],
                'examples' => [
                    ['Grade 5', 'A', 'Mathematics', 'teacher@schoolerp.local', 'Monday', '08:00', '08:40', 'R1'],
                ],
                'instructions' => [
                    'Day: Monday to Saturday, or 1 to 6. Times use HH:MM. Class, section, and subject must already exist.',
                    'Teacher, class, and room conflicts are rejected.',
                ],
            ],
        ];
    }

    public static function get(string $module): array
    {
        $modules = self::all();
        abort_unless(isset($modules[$module]), 404);

        return $modules[$module];
    }

    public static function authorize(User $user, string $module): void
    {
        $definition = self::get($module);
        abort_unless($user->hasPermission('imports.manage') && $user->hasPermission($definition['permission']), 403);
    }

    public static function allowedFor(User $user): array
    {
        if (! $user->hasPermission('imports.manage')) {
            return [];
        }

        return collect(self::all())
            ->filter(fn (array $definition) => $user->hasPermission($definition['permission']))
            ->all();
    }
}
