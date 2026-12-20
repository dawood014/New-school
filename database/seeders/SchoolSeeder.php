<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\ClassSection;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Grade;
use App\Models\Notice;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::query()->updateOrCreate(
            ['name' => '2026-2027'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'is_current' => true,
            ]
        );

        AcademicSession::query()->where('id', '!=', $session->id)->update(['is_current' => false]);

        SchoolSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'school_name' => 'School ERP Academy',
                'email' => 'info@schoolerp.local',
                'phone' => '021-111-000-111',
                'address' => 'Main Campus, Education Road',
                'academic_session_id' => $session->id,
            ]
        );

        $grades = [
            ['A+', 90, 100, 4.0, 'Outstanding'],
            ['A', 80, 89.99, 3.7, 'Excellent'],
            ['B', 70, 79.99, 3.0, 'Good'],
            ['C', 60, 69.99, 2.3, 'Satisfactory'],
            ['D', 50, 59.99, 1.7, 'Pass'],
            ['F', 0, 49.99, 0.0, 'Fail'],
        ];

        foreach ($grades as [$name, $min, $max, $gpa, $remarks]) {
            Grade::query()->updateOrCreate(
                ['name' => $name],
                ['min_percent' => $min, 'max_percent' => $max, 'gpa' => $gpa, 'remarks' => $remarks]
            );
        }

        $classFive = SchoolClass::query()->updateOrCreate(
            ['name' => 'Grade 5'],
            ['numeric_order' => 5, 'status' => 'active']
        );
        $classSix = SchoolClass::query()->updateOrCreate(
            ['name' => 'Grade 6'],
            ['numeric_order' => 6, 'status' => 'active']
        );

        $sectionA = Section::query()->firstOrCreate(['name' => 'A']);
        $sectionB = Section::query()->firstOrCreate(['name' => 'B']);

        $teacherUser = User::query()->where('email', 'teacher@schoolerp.local')->first();
        $teacher = Teacher::query()->updateOrCreate(
            ['employee_id' => 'T-1001'],
            [
                'user_id' => $teacherUser?->id,
                'first_name' => 'Ayesha',
                'last_name' => 'Khan',
                'email' => 'teacher@schoolerp.local',
                'phone' => '03007654321',
                'gender' => 'female',
                'joining_date' => '2022-08-01',
                'qualification' => 'M.Ed',
                'specialization' => 'Mathematics',
                'status' => 'active',
            ]
        );

        Teacher::query()->updateOrCreate(
            ['employee_id' => 'T-1002'],
            [
                'first_name' => 'Bilal',
                'last_name' => 'Ahmed',
                'email' => 'bilal.teacher@schoolerp.local',
                'phone' => '03001112233',
                'gender' => 'male',
                'joining_date' => '2021-04-15',
                'qualification' => 'M.Sc',
                'specialization' => 'Science',
                'status' => 'active',
            ]
        );

        ClassSection::query()->updateOrCreate(
            ['school_class_id' => $classFive->id, 'section_id' => $sectionA->id],
            ['class_teacher_id' => $teacher->id, 'capacity' => 40]
        );
        ClassSection::query()->updateOrCreate(
            ['school_class_id' => $classFive->id, 'section_id' => $sectionB->id],
            ['capacity' => 40]
        );
        ClassSection::query()->updateOrCreate(
            ['school_class_id' => $classSix->id, 'section_id' => $sectionA->id],
            ['capacity' => 40]
        );

        $subjects = [
            ['Mathematics', 'MATH', 'core'],
            ['English', 'ENG', 'core'],
            ['Science', 'SCI', 'core'],
            ['Urdu', 'URD', 'core'],
            ['Computer', 'COMP', 'elective'],
        ];

        foreach ($subjects as [$name, $code, $type]) {
            $subject = Subject::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type]
            );
            $classFive->subjects()->syncWithoutDetaching([
                $subject->id => ['teacher_id' => $teacher->id],
            ]);
            $classSix->subjects()->syncWithoutDetaching([
                $subject->id => ['teacher_id' => $teacher->id],
            ]);
        }

        $parentUser = User::query()->where('email', 'parent@schoolerp.local')->first();
        $parent = ParentGuardian::query()->updateOrCreate(
            ['email' => 'parent@schoolerp.local'],
            [
                'user_id' => $parentUser?->id,
                'first_name' => 'Imran',
                'last_name' => 'Ali',
                'phone' => '03001230000',
                'occupation' => 'Engineer',
                'relation' => 'father',
                'address' => 'House 12, Street 4',
            ]
        );

        $studentUser = User::query()->where('email', 'student@schoolerp.local')->first();
        $student = Student::query()->updateOrCreate(
            ['admission_no' => 'ADM-2026-001'],
            [
                'user_id' => $studentUser?->id,
                'parent_guardian_id' => $parent->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $classFive->id,
                'section_id' => $sectionA->id,
                'roll_no' => '1',
                'first_name' => 'Ahmed',
                'last_name' => 'Ali',
                'email' => 'student@schoolerp.local',
                'gender' => 'male',
                'date_of_birth' => '2015-03-12',
                'admission_date' => '2026-04-05',
                'status' => 'active',
            ]
        );

        Student::query()->updateOrCreate(
            ['admission_no' => 'ADM-2026-002'],
            [
                'parent_guardian_id' => $parent->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $classFive->id,
                'section_id' => $sectionA->id,
                'roll_no' => '2',
                'first_name' => 'Sara',
                'last_name' => 'Ali',
                'gender' => 'female',
                'date_of_birth' => '2015-09-20',
                'admission_date' => '2026-04-05',
                'status' => 'active',
            ]
        );

        StudentHistory::query()->firstOrCreate(
            ['student_id' => $student->id, 'action' => 'admitted'],
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $classFive->id,
                'section_id' => $sectionA->id,
                'notes' => 'Initial admission',
            ]
        );

        $feeTypes = [
            ['Tuition Fee', 'TUITION'],
            ['Admission Fee', 'ADMISSION'],
            ['Examination Fee', 'EXAM'],
            ['Transport Fee', 'TRANSPORT'],
        ];

        foreach ($feeTypes as [$name, $code]) {
            FeeType::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }

        $tuition = FeeType::query()->where('code', 'TUITION')->first();
        $examFee = FeeType::query()->where('code', 'EXAM')->first();

        FeeStructure::query()->updateOrCreate(
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $classFive->id,
                'fee_type_id' => $tuition->id,
            ],
            ['amount' => 5000, 'frequency' => 'monthly', 'due_day' => 10]
        );
        FeeStructure::query()->updateOrCreate(
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $classFive->id,
                'fee_type_id' => $examFee->id,
            ],
            ['amount' => 1500, 'frequency' => 'term', 'due_day' => 10]
        );

        Notice::query()->updateOrCreate(
            ['title' => 'Welcome to the new academic session'],
            [
                'body' => 'Classes for 2026-2027 are now open. Please review attendance, fees, and examination schedules from your dashboard.',
                'audience' => 'all',
                'is_published' => true,
                'published_at' => now(),
                'created_by' => User::query()->where('email', 'admin@schoolerp.local')->value('id'),
            ]
        );
    }
}
