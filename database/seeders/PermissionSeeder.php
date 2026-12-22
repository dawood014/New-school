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
            ['ai.assistant', 'Use AI software assistant', 'ai'],
            ['ai.analytics', 'View AI student analytics', 'ai'],
            ['ai.reports', 'Generate AI reports', 'ai'],
            ['ai.fees', 'View AI fee intelligence', 'ai'],
            ['ai.whatsapp', 'Manage WhatsApp AI integration', 'ai'],
            ['ai.teacher', 'Use AI teacher assistant', 'ai'],
            ['ai.settings', 'Manage AI settings', 'ai'],
            ['online_exams.manage', 'Manage online examinations', 'ai'],
            ['online_exams.take', 'Attempt online examinations', 'ai'],
            ['imports.manage', 'Import records from Excel or CSV', 'imports'],
            ['imports.history', 'View import history', 'imports'],
        ];

        foreach ($permissions as [$slug, $name, $module]) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module]
            );
        }
    }
}
