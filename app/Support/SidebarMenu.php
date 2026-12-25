<?php

namespace App\Support;

use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class SidebarMenu
{
    public static function items(?User $user = null): array
    {
        $user ??= auth()->user();
        if (! $user) {
            return [];
        }

        $items = [];

        if ($user->hasPermission('dashboard.view')) {
            $items[] = self::link('dashboard', 'Dashboard', 'dashboard', 'home');
        }

        if ($user->hasRole('super_admin')) {
            $items[] = self::link('platform.dashboard', 'Platform Admin', 'platform.*', 'shield');
        }

        $items[] = self::link('support.index', 'Support', 'support.*', 'chat');
        $items[] = self::link('profile', 'My Profile', 'profile', 'student');

        $items[] = self::group('admissions', 'Admissions', 'clipboard', [
            self::link('admissions.index', 'Applications', 'admissions.*', 'clipboard', 'admissions.view'),
            self::link('admissions.report', 'Admission Reports', 'admissions.report', 'file', 'admissions.view'),
        ]);

        $items[] = self::group('people', 'People Management', 'users', [
            self::link('students.index', 'Students', 'students.*', 'student', 'students.view'),
            self::link('teachers.index', 'Teachers', 'teachers.*', 'teacher', 'teachers.view'),
            self::link('parents.index', 'Parents', 'parents.*', 'parent', 'parents.view'),
            self::link('users.index', 'Users & Roles', 'users.*', 'shield', 'users.manage'),
        ]);

        $items[] = self::group('academics', 'Academic Management', 'book', [
            self::link('classes.index', 'Classes & Sections', ['classes.*', 'sections.*'], 'building', 'classes.manage'),
            self::link('subjects.index', 'Subjects', 'subjects.*', 'bookmark', 'subjects.manage'),
            self::link('sessions.index', 'Academic Sessions', 'sessions.*', 'calendar', 'sessions.manage'),
            self::link('timetable.index', 'Timetable', 'timetable.*', 'clock', 'timetable.view'),
            self::link('homework.index', 'Homework', 'homework.*', 'clipboard', 'homework.view'),
            self::link('exams.index', 'Examinations', 'exams.*', 'file', 'exams.manage'),
            self::link('online-exams.index', 'Online Examinations', 'online-exams.*', 'monitor', ['online_exams.manage', 'online_exams.quiz']),
            self::link('question-bank.reviews', 'Question Bank Review', 'question-bank.*', 'file', 'online_exams.manage'),
            self::link('my-exams.index', 'My Online Exams', 'my-exams.*', 'monitor', 'online_exams.take', ['student']),
        ]);

        $items[] = self::group('attendance', 'Attendance Management', 'check', [
            self::link('attendance.index', 'Student Attendance', 'attendance.*', 'check', 'attendance.manage'),
            self::link('staff-attendance.index', 'Teacher Attendance', 'staff-attendance.*', 'check', 'attendance.manage', ['super_admin', 'school_admin', 'principal']),
        ]);

        $items[] = self::group('transport', 'Transport Management', 'building', [
            self::link('transport.index', 'Transport', 'transport.index', 'building', 'transport.manage'),
            self::link('transport.report', 'Transport Reports', 'transport.report', 'file', 'transport.manage'),
        ]);

        $items[] = self::group('library', 'Library Management', 'book', [
            self::link('library.index', 'Library', 'library.index', 'book', 'library.manage'),
            self::link('library.report', 'Library Reports', 'library.report', 'file', 'library.manage'),
        ]);

        $items[] = self::group('inventory', 'Inventory Management', 'database', [
            self::link('inventory.index', 'Inventory & Assets', 'inventory.index', 'database', 'inventory.manage'),
            self::link('inventory.report', 'Inventory Reports', 'inventory.report', 'file', 'inventory.manage'),
        ]);

        $items[] = self::group('hr', 'HR Management', 'teacher', [
            self::link('hr.index', 'HR & Payroll', 'hr.index', 'teacher', 'hr.manage'),
            self::link('hr.report', 'HR Reports', 'hr.report', 'file', 'hr.manage'),
        ]);

        $items[] = self::group('finance', 'Financial Management', 'wallet', [
            self::link('fees.index', 'Fees', 'fees.*', 'wallet', 'fees.manage'),
            self::link('payments.index', 'Online Payments', 'payments.*', 'wallet', 'payments.manage'),
            self::link('accounting.index', 'Accounting', 'accounting.index', 'wallet', 'accounting.manage'),
            self::link('accounting.reports', 'Financial Reports', 'accounting.reports', 'chart', 'reports.view'),
            self::link('ai.fees', 'Fee Intelligence', 'ai.fees*', 'chart', 'ai.fees'),
        ]);

        $items[] = self::group('communication', 'Communication', 'megaphone', [
            self::link('notices.index', 'Notices', 'notices.*', 'megaphone', 'notices.view'),
            self::link('communication.index', 'Parent-Teacher Messages', 'communication.*', 'chat', 'communication.use'),
            self::link('ai.whatsapp', 'WhatsApp Assistant', 'ai.whatsapp*', 'chat', 'ai.whatsapp'),
        ]);

        $items[] = self::group('services', 'Student Services', 'student', [
            self::link('discipline.index', 'Discipline', 'discipline.index', 'shield', 'discipline.view'),
            self::link('discipline.report', 'Discipline Reports', 'discipline.report', 'file', 'discipline.manage'),
            self::link('certificates.index', 'Certificates', 'certificates.*', 'file', 'certificates.manage'),
        ]);

        $items[] = self::group('events', 'Events & Calendar', 'calendar', [
            self::link('events.index', 'School Calendar', 'events.*', 'calendar', 'events.view'),
        ]);

        $items[] = self::group('reports', 'Reports & Analytics', 'chart', [
            self::link('reports.index', 'General Reports', 'reports.index', 'file', 'reports.view'),
            self::link('reports.teacher-attendance', 'Teacher Attendance Report', 'reports.teacher-attendance*', 'check', 'attendance.manage', ['super_admin', 'school_admin', 'principal']),
            self::link('ai.analytics', 'Student Analytics', 'ai.analytics', 'chart', 'ai.analytics'),
            self::link('ai.reports', 'Report Generation', 'ai.reports*', 'file', 'ai.reports'),
        ]);

        $items[] = self::group('teaching', 'Staff & Teaching', 'teacher', [
            self::link('ai.teacher', 'Teacher Assistant', 'ai.teacher*', 'teacher', 'ai.teacher'),
        ]);

        $items[] = self::group('data', 'Data Management', 'database', [
            self::link('imports.history', 'Import History', 'imports.*', 'database', 'imports.history'),
        ]);

        $items[] = self::group('settings', 'Settings', 'cog', [
            self::link('settings.general', 'General Settings', 'settings.general', 'cog', 'users.manage'),
            self::link('settings.system', 'System Settings', 'settings.system', 'cog', 'users.manage'),
            self::link('advanced.index', 'Advanced Operations', 'advanced.*', 'cog', 'advanced.manage'),
            self::link('ai.settings', 'Advanced Settings', 'ai.settings', 'cog', 'ai.settings'),
        ]);

        if ($user->hasRole(['student', 'parent', 'teacher'])) {
            $portal = [
                self::link('profile', 'My Profile', 'profile', 'student'),
                self::link('portal.attendance', 'My Attendance', 'portal.attendance', 'check'),
                self::link('portal.results', 'My Results', 'portal.results', 'file'),
            ];
            if ($user->hasRole(['parent', 'student'])) {
                $portal[] = self::link('portal.fees', 'Fee Records', 'portal.fees', 'wallet');
            }
            if ($user->hasRole('student')) {
                $portal[] = self::link('portal.homework', 'My Homework', 'portal.homework', 'clipboard');
                if (AiSetting::query()->value('student_learning_enabled')) {
                    $portal[] = self::link('ai.learning', 'Learning Help', 'ai.learning', 'book');
                }
            }
            $items[] = self::group('portal', 'My Portal', 'student', $portal);
        }

        return array_values(array_filter(array_map(
            fn (array $item) => self::filterItem($item, $user),
            $items
        )));
    }

    public static function isActive(array $item): bool
    {
        $patterns = $item['match'] ?? [];
        foreach ((array) $patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return isset($item['route']) && request()->routeIs($item['route']);
    }

    public static function groupIsActive(array $group): bool
    {
        foreach ($group['children'] ?? [] as $child) {
            if (self::isActive($child)) {
                return true;
            }
        }

        return false;
    }

    private static function filterItem(array $item, User $user): ?array
    {
        if (($item['type'] ?? '') === 'group') {
            $children = array_values(array_filter(array_map(
                fn (array $child) => self::filterItem($child, $user),
                $item['children'] ?? []
            )));

            if ($children === []) {
                return null;
            }

            $item['children'] = $children;
            $item['open'] = self::groupIsActive($item);

            return $item;
        }

        if (! empty($item['roles']) && ! $user->hasRole($item['roles'])) {
            return null;
        }

        if (! empty($item['permission'])) {
            $permissions = (array) $item['permission'];
            $allowed = collect($permissions)->contains(fn ($permission) => $user->hasPermission($permission));
            if (! $allowed) {
                return null;
            }
        }

        if (! empty($item['route']) && ! Route::has($item['route'])) {
            return null;
        }

        $item['active'] = self::isActive($item);

        return $item;
    }

    private static function group(string $key, string $label, string $icon, array $children): array
    {
        return [
            'type' => 'group',
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'children' => $children,
        ];
    }

    private static function link(
        string $route,
        string $label,
        string|array $match,
        string $icon,
        string|array|null $permission = null,
        ?array $roles = null,
    ): array {
        return [
            'type' => 'link',
            'route' => $route,
            'label' => $label,
            'match' => $match,
            'icon' => $icon,
            'permission' => $permission,
            'roles' => $roles,
        ];
    }
}
