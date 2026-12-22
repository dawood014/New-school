<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin' => ['Super Admin', 'Full system access'],
            'school_admin' => ['School Admin', 'School operations administrator'],
            'principal' => ['Principal', 'Academic leadership'],
            'accountant' => ['Accountant', 'Fee and finance operations'],
            'teacher' => ['Teacher', 'Classroom and academic staff'],
            'examination_controller' => ['Examination Controller', 'Examination and results'],
            'student' => ['Student', 'Student portal access'],
            'parent' => ['Parent', 'Parent portal access'],
        ];

        foreach ($roles as $slug => [$name, $description]) {
            Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description]
            );
        }

        $all = Permission::query()->pluck('id', 'slug');

        $map = [
            'super_admin' => $all->keys()->all(),
            'school_admin' => $all->keys()->all(),
            'principal' => [
                'dashboard.view', 'students.view', 'teachers.view', 'parents.view',
                'attendance.view', 'attendance.manage', 'exams.view', 'exams.manage',
                'timetable.view', 'homework.view', 'notices.view', 'notices.manage', 'reports.view',
                'ai.assistant', 'ai.analytics', 'ai.reports', 'online_exams.manage',
                'imports.manage', 'imports.history',
            ],
            'accountant' => [
                'dashboard.view', 'students.view', 'fees.view', 'fees.manage', 'reports.view', 'notices.view',
                'ai.fees', 'ai.reports', 'imports.manage', 'imports.history',
            ],
            'teacher' => [
                'dashboard.view', 'students.view', 'attendance.view', 'attendance.manage',
                'exams.view', 'exams.manage', 'timetable.view', 'homework.view', 'homework.manage', 'notices.view',
                'ai.teacher', 'ai.analytics', 'online_exams.manage', 'imports.manage', 'imports.history',
            ],
            'examination_controller' => [
                'dashboard.view', 'students.view', 'exams.view', 'exams.manage', 'reports.view', 'notices.view',
                'ai.analytics', 'ai.reports', 'online_exams.manage', 'imports.manage', 'imports.history',
            ],
            'student' => [
                'dashboard.view', 'attendance.view', 'exams.view', 'fees.view',
                'timetable.view', 'homework.view', 'notices.view',
                'online_exams.take', 'ai.analytics',
            ],
            'parent' => [
                'dashboard.view', 'attendance.view', 'exams.view', 'fees.view',
                'homework.view', 'notices.view', 'ai.analytics',
            ],
        ];

        foreach ($map as $roleSlug => $permissionSlugs) {
            $role = Role::query()->where('slug', $roleSlug)->first();
            $ids = collect($permissionSlugs)->map(fn ($slug) => $all[$slug] ?? null)->filter()->values();
            $role?->permissions()->sync($ids);
        }
    }
}
