<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['dashboard.view', 'View dashboard', 'dashboard'],
            ['students.view', 'View students', 'students'],
            ['students.manage', 'Manage students', 'students'],
            ['teachers.view', 'View teachers', 'teachers'],
            ['teachers.manage', 'Manage teachers', 'teachers'],
            ['parents.view', 'View parents', 'parents'],
            ['parents.manage', 'Manage parents', 'parents'],
            ['classes.manage', 'Manage classes and sections', 'academics'],
            ['subjects.manage', 'Manage subjects', 'academics'],
            ['sessions.manage', 'Manage academic sessions', 'academics'],
            ['attendance.view', 'View attendance', 'attendance'],
            ['attendance.manage', 'Manage attendance', 'attendance'],
            ['exams.view', 'View examinations', 'exams'],
            ['exams.manage', 'Manage examinations', 'exams'],
            ['fees.view', 'View fees', 'fees'],
            ['fees.manage', 'Manage fees', 'fees'],
            ['timetable.view', 'View timetable', 'timetable'],
            ['timetable.manage', 'Manage timetable', 'timetable'],
            ['homework.view', 'View homework', 'homework'],
            ['homework.manage', 'Manage homework', 'homework'],
            ['notices.view', 'View notices', 'notices'],
            ['notices.manage', 'Manage notices', 'notices'],
            ['reports.view', 'View reports', 'reports'],
            ['users.manage', 'Manage users and roles', 'users'],
            ['ai.assistant', 'Use software assistant', 'assistant'],
            ['ai.analytics', 'View student analytics', 'analytics'],
            ['ai.reports', 'Generate reports', 'reports'],
            ['ai.fees', 'View fee intelligence', 'fees'],
            ['ai.whatsapp', 'Manage WhatsApp assistant', 'whatsapp'],
            ['ai.teacher', 'Use teacher assistant', 'teaching'],
            ['ai.settings', 'Manage advanced settings', 'settings'],
            ['online_exams.manage', 'Manage online examinations', 'exams'],
            ['online_exams.quiz', 'Create and manage class quizzes', 'exams'],
            ['online_exams.take', 'Attempt online examinations', 'exams'],
            ['imports.manage', 'Import records from Excel or CSV', 'imports'],
            ['imports.history', 'View import history', 'imports'],
            ['admissions.view', 'View admission applications', 'admissions'],
            ['admissions.manage', 'Manage admission applications', 'admissions'],
            ['transport.manage', 'Manage school transport', 'transport'],
            ['library.manage', 'Manage library', 'library'],
            ['inventory.manage', 'Manage inventory and assets', 'inventory'],
            ['hr.manage', 'Manage HR and payroll', 'hr'],
            ['payments.manage', 'Manage online payments', 'payments'],
            ['communication.use', 'Use parent-teacher communication', 'communication'],
            ['communication.manage', 'Manage parent-teacher communication', 'communication'],
            ['discipline.view', 'View discipline records', 'discipline'],
            ['discipline.manage', 'Manage discipline records', 'discipline'],
            ['events.view', 'View school calendar', 'events'],
            ['events.manage', 'Manage school events', 'events'],
            ['certificates.manage', 'Manage certificates and documents', 'certificates'],
            ['accounting.manage', 'Manage accounting and financial reports', 'accounting'],
            ['advanced.manage', 'Manage advanced school operations', 'advanced'],
            ['settings.backup', 'Create and download backups', 'settings'],
            ['audit.view', 'View audit logs', 'settings'],
        ];

        foreach ($permissions as [$slug, $name, $module]) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module]
            );
        }
    }
}
