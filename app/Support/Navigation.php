<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class Navigation
{
    public const SESSION_KEY = 'erp.nav.stack';

    private const MAX_STACK = 25;

    public static function remember(Request $request): void
    {
        $uri = self::normalizeUri($request->getRequestUri());
        if ($uri === null) {
            return;
        }

        $stack = self::stack();
        $path = self::pathOf($uri);
        $index = self::lastIndexByPath($stack, $path);

        if ($index !== null) {
            $stack = array_slice($stack, 0, $index + 1);
            $stack[$index] = $uri;
        } elseif ($stack !== [] && self::pathOf((string) end($stack)) === $path) {
            $stack[array_key_last($stack)] = $uri;
        } else {
            $stack[] = $uri;
        }

        if (count($stack) > self::MAX_STACK) {
            $stack = array_slice($stack, -self::MAX_STACK);
        }

        session([self::SESSION_KEY => array_values($stack)]);
    }

    public static function shouldShowBack(?Request $request = null): bool
    {
        $request ??= request();
        $name = $request->route()?->getName();

        return $request->user() !== null
            && $name !== 'dashboard'
            && $name !== 'login';
    }

    public static function backUrl(?string $fallback = null): string
    {
        $request = request();
        $current = self::normalizeUri($request->getRequestUri()) ?? '/dashboard';

        $previous = self::previousFromStack($current);
        if ($previous) {
            return $previous;
        }

        $referer = self::safeReferer($request, $current);
        if ($referer) {
            return $referer;
        }

        if (is_string($fallback) && $fallback !== '') {
            $resolved = self::resolveFallback($fallback);
            if ($resolved && $resolved !== $current) {
                return $resolved;
            }
        }

        return self::fallbackUrl($request);
    }

    public static function printBackUrl(): string
    {
        $request = request();
        $current = self::normalizeUri($request->getRequestUri()) ?? '';

        $referer = self::safeReferer($request, $current);
        if ($referer) {
            return $referer;
        }

        $stack = self::stack();
        if ($stack !== []) {
            $top = (string) end($stack);
            if ($top !== '' && $top !== $current) {
                return $top;
            }
        }

        return self::fallbackUrl($request);
    }

    public static function breadcrumbs(?string $currentTitle = null): array
    {
        $request = request();
        $name = (string) $request->route()?->getName();
        $title = $currentTitle ?: 'Current page';
        $crumbs = [
            ['label' => 'Dashboard', 'url' => self::safeRoute('dashboard')],
        ];

        if ($name === 'dashboard' || $name === '') {
            return [['label' => 'Dashboard', 'url' => null]];
        }

        foreach (self::breadcrumbTrail($name, $request, $title) as $crumb) {
            $crumbs[] = $crumb;
        }

        $last = array_key_last($crumbs);
        $crumbs[$last]['url'] = null;

        return $crumbs;
    }

    public static function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->user() === null) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson() || $request->wantsJson()) {
            return false;
        }

        $name = (string) $request->route()?->getName();
        if ($name === '' || in_array($name, ['login', 'logout'], true)) {
            return false;
        }

        return ! self::isDownloadRoute($name);
    }

    private static function isDownloadRoute(string $name): bool
    {
        return str_ends_with($name, '.print')
            || str_ends_with($name, '.pdf')
            || str_ends_with($name, '.export')
            || str_ends_with($name, '.errors')
            || str_ends_with($name, '.status')
            || str_ends_with($name, '.template')
            || $name === 'ai.assistant.widget';
    }

    private static function previousFromStack(string $current): ?string
    {
        $stack = self::stack();
        $path = self::pathOf($current);

        for ($i = count($stack) - 1; $i >= 0; $i--) {
            if (self::pathOf($stack[$i]) === $path) {
                return $i > 0 ? $stack[$i - 1] : null;
            }
        }

        if (count($stack) >= 2) {
            return $stack[count($stack) - 2];
        }

        return null;
    }

    private static function fallbackUrl(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        return match (true) {
            $name === 'students.create', $name === 'students.show', $name === 'students.print' => self::safeRoute('students.index'),
            $name === 'students.edit' => self::modelRoute('students.show', 'student', 'students.index'),
            str_starts_with($name, 'students.') => self::safeRoute('dashboard'),

            $name === 'teachers.create', $name === 'teachers.show', $name === 'teachers.print' => self::safeRoute('teachers.index'),
            $name === 'teachers.edit' => self::modelRoute('teachers.show', 'teacher', 'teachers.index'),
            str_starts_with($name, 'teachers.') => self::safeRoute('dashboard'),

            $name === 'parents.create', $name === 'parents.show', $name === 'parents.print' => self::safeRoute('parents.index'),
            $name === 'parents.edit' => self::modelRoute('parents.show', 'parent', 'parents.index'),
            str_starts_with($name, 'parents.') => self::safeRoute('dashboard'),

            $name === 'classes.create', $name === 'classes.show' => self::safeRoute('classes.index'),
            $name === 'classes.edit' => self::modelRoute('classes.show', 'class', 'classes.index'),
            $name === 'sections.index' => self::safeRoute('classes.index'),
            str_starts_with($name, 'classes.') => self::safeRoute('dashboard'),

            $name === 'subjects.create', $name === 'subjects.show' => self::safeRoute('subjects.index'),
            $name === 'subjects.edit' => self::modelRoute('subjects.show', 'subject', 'subjects.index'),
            str_starts_with($name, 'subjects.') => self::safeRoute('dashboard'),

            $name === 'exams.show', $name === 'exams.print' => self::safeRoute('exams.index'),
            $name === 'exams.marks' => self::modelRoute('exams.show', 'exam', 'exams.index'),
            str_starts_with($name, 'exams.') => self::safeRoute('dashboard'),

            $name === 'fees.show', $name === 'fees.print' => self::safeRoute('fees.index'),
            str_starts_with($name, 'fees.') => self::safeRoute('dashboard'),

            $name === 'homework.show' => self::safeRoute('homework.index'),
            str_starts_with($name, 'homework.') => self::safeRoute('dashboard'),

            str_starts_with($name, 'reports.') && $name !== 'reports.index' => self::safeRoute('reports.index'),
            str_starts_with($name, 'reports.') => self::safeRoute('dashboard'),

            $name === 'imports.create' => self::importModuleIndex((string) $request->route('module')),
            $name === 'imports.preview' => self::importPreviewFallback($request),
            $name === 'imports.show' => self::safeRoute('imports.history'),
            str_starts_with($name, 'imports.') => self::safeRoute('dashboard'),

            $name === 'ai.reports.show', $name === 'ai.reports.pdf' => self::safeRoute('ai.reports'),
            str_starts_with($name, 'settings.') => self::safeRoute('dashboard'),
            str_starts_with($name, 'ai.') => self::safeRoute('dashboard'),

            $name === 'online-exams.show', $name === 'online-exams.pdf' => self::safeRoute('online-exams.index'),
            $name === 'online-exams.review' => self::modelRoute('online-exams.show', 'onlineExam', 'online-exams.index'),
            str_starts_with($name, 'online-exams.') => self::safeRoute('dashboard'),

            $name === 'my-exams.show' => self::safeRoute('my-exams.index'),
            $name === 'my-exams.take' => self::modelRoute('my-exams.show', 'onlineExam', 'my-exams.index'),
            str_starts_with($name, 'my-exams.') => self::safeRoute('dashboard'),

            str_starts_with($name, 'portal.') => self::safeRoute('dashboard'),

            default => self::safeRoute('dashboard'),
        };
    }

    private static function breadcrumbTrail(string $name, Request $request, string $title): array
    {
        $student = $request->route('student');
        $teacher = $request->route('teacher');
        $parent = $request->route('parent');
        $class = $request->route('class');
        $subject = $request->route('subject');
        $exam = $request->route('exam');
        $invoice = $request->route('invoice');
        $homework = $request->route('homework');
        $report = $request->route('report');
        $onlineExam = $request->route('onlineExam');
        $batch = $request->route('batch');

        return match (true) {
            str_starts_with($name, 'students.') => self::trail('Students', 'students.index', $name, [
                'students.create' => 'Add Student',
                'students.show' => self::label($student, 'fullName', $title),
                'students.edit' => 'Edit Student',
                'students.print' => 'Print Student',
            ], $name === 'students.edit' && $student ? [
                ['label' => self::label($student, 'fullName', 'Student Details'), 'url' => route('students.show', $student, false)],
                ['label' => 'Edit Student', 'url' => null],
            ] : null),

            str_starts_with($name, 'teachers.') => self::trail('Teachers', 'teachers.index', $name, [
                'teachers.create' => 'Add Teacher',
                'teachers.show' => self::label($teacher, 'fullName', $title),
                'teachers.edit' => 'Edit Teacher',
                'teachers.print' => 'Print Teacher',
            ], $name === 'teachers.edit' && $teacher ? [
                ['label' => self::label($teacher, 'fullName', 'Teacher Details'), 'url' => route('teachers.show', $teacher, false)],
                ['label' => 'Edit Teacher', 'url' => null],
            ] : null),

            str_starts_with($name, 'parents.') => self::trail('Parents', 'parents.index', $name, [
                'parents.create' => 'Add Parent',
                'parents.show' => self::label($parent, 'fullName', $title),
                'parents.edit' => 'Edit Parent',
                'parents.print' => 'Print Parent',
            ], $name === 'parents.edit' && $parent ? [
                ['label' => self::label($parent, 'fullName', 'Parent Details'), 'url' => route('parents.show', $parent, false)],
                ['label' => 'Edit Parent', 'url' => null],
            ] : null),

            str_starts_with($name, 'classes.') || $name === 'sections.index' => $name === 'sections.index'
                ? [
                    ['label' => 'Classes', 'url' => self::safeRoute('classes.index')],
                    ['label' => 'Sections', 'url' => null],
                ]
                : self::trail('Classes', 'classes.index', $name, [
                    'classes.create' => 'Add Class',
                    'classes.show' => self::label($class, 'name', $title),
                    'classes.edit' => 'Edit Class',
                ], $name === 'classes.edit' && $class ? [
                    ['label' => self::label($class, 'name', 'Class Details'), 'url' => route('classes.show', $class, false)],
                    ['label' => 'Edit Class', 'url' => null],
                ] : null),

            str_starts_with($name, 'subjects.') => self::trail('Subjects', 'subjects.index', $name, [
                'subjects.create' => 'Add Subject',
                'subjects.show' => self::label($subject, 'name', $title),
                'subjects.edit' => 'Edit Subject',
            ], $name === 'subjects.edit' && $subject ? [
                ['label' => self::label($subject, 'name', 'Subject Details'), 'url' => route('subjects.show', $subject, false)],
                ['label' => 'Edit Subject', 'url' => null],
            ] : null),

            $name === 'sessions.index' => [['label' => 'Academic Sessions', 'url' => null]],
            $name === 'attendance.index' => [['label' => 'Student Attendance', 'url' => null]],
            $name === 'staff-attendance.index' => [['label' => 'Teacher Attendance', 'url' => null]],

            str_starts_with($name, 'exams.') => self::trail('Examinations', 'exams.index', $name, [
                'exams.show' => self::label($exam, 'name', $title),
                'exams.marks' => 'Enter Marks',
                'exams.print' => 'Print Examination',
            ], $name === 'exams.marks' && $exam ? [
                ['label' => self::label($exam, 'name', 'Examination'), 'url' => route('exams.show', $exam, false)],
                ['label' => 'Results / Marks', 'url' => null],
            ] : null),

            str_starts_with($name, 'fees.') => self::trail('Fees', 'fees.index', $name, [
                'fees.show' => self::label($invoice, 'invoice_no', $title),
                'fees.print' => 'Print Invoice',
            ]),

            $name === 'timetable.index' => [['label' => 'Timetable', 'url' => null]],

            str_starts_with($name, 'homework.') => self::trail('Homework', 'homework.index', $name, [
                'homework.show' => self::label($homework, 'title', $title),
            ]),

            $name === 'notices.index' => [['label' => 'Notices', 'url' => null]],
            $name === 'users.index' => [['label' => 'Users & Roles', 'url' => null]],

            str_starts_with($name, 'reports.') => self::trail('Reports', 'reports.index', $name, [
                'reports.students' => 'Student Report',
                'reports.attendance' => 'Attendance Report',
                'reports.fees' => 'Fee Report',
                'reports.exams' => 'Examination Report',
            ]),

            $name === 'imports.history' => [['label' => 'Import History', 'url' => null]],
            $name === 'imports.create' => [
                ['label' => 'Import History', 'url' => self::safeRoute('imports.history')],
                ['label' => $title, 'url' => null],
            ],
            $name === 'imports.preview' => [
                ['label' => 'Import History', 'url' => self::safeRoute('imports.history')],
                ['label' => 'Import Preview', 'url' => null],
            ],
            $name === 'imports.show' => [
                ['label' => 'Import History', 'url' => self::safeRoute('imports.history')],
                ['label' => $batch ? 'Import #'.$batch->id : $title, 'url' => null],
            ],

            $name === 'ai.analytics' => [['label' => 'Student Analytics', 'url' => null]],
            $name === 'ai.reports' => [['label' => 'Report Generation', 'url' => null]],
            $name === 'ai.reports.show' => [
                ['label' => 'Report Generation', 'url' => self::safeRoute('ai.reports')],
                ['label' => self::label($report, 'title', $title), 'url' => null],
            ],
            $name === 'ai.fees' => [['label' => 'Fee Intelligence', 'url' => null]],
            $name === 'ai.whatsapp' => [['label' => 'WhatsApp Assistant', 'url' => null]],
            $name === 'ai.teacher' => [['label' => 'Teacher Assistant', 'url' => null]],
            $name === 'ai.settings' => [['label' => 'Advanced Settings', 'url' => null]],
            $name === 'settings.general' => [['label' => 'General Settings', 'url' => null]],
            $name === 'settings.system' => [['label' => 'System Settings', 'url' => null]],
            $name === 'ai.learning' => [['label' => 'Learning Help', 'url' => null]],
            $name === 'ai.assistant' => [['label' => 'Software Assistant', 'url' => null]],

            str_starts_with($name, 'online-exams.') => self::trail('Online Examinations', 'online-exams.index', $name, [
                'online-exams.show' => self::label($onlineExam, 'title', $title),
                'online-exams.review' => 'Review Attempt',
            ], $name === 'online-exams.review' && $onlineExam ? [
                ['label' => self::label($onlineExam, 'title', 'Online Examination'), 'url' => route('online-exams.show', $onlineExam, false)],
                ['label' => 'Review Attempt', 'url' => null],
            ] : null),

            str_starts_with($name, 'my-exams.') => self::trail('My Online Exams', 'my-exams.index', $name, [
                'my-exams.show' => self::label($onlineExam, 'title', $title),
                'my-exams.take' => 'Take Examination',
            ], $name === 'my-exams.take' && $onlineExam ? [
                ['label' => self::label($onlineExam, 'title', 'Exam Details'), 'url' => route('my-exams.show', $onlineExam, false)],
                ['label' => 'Take Examination', 'url' => null],
            ] : null),

            $name === 'profile', $name === 'profile.update', $name === 'portal.profile' => [['label' => 'My Profile', 'url' => null]],
            $name === 'portal.attendance' => [['label' => 'My Attendance', 'url' => null]],
            $name === 'portal.results' => [['label' => 'My Results', 'url' => null]],
            $name === 'portal.fees' => [['label' => 'Fee Records', 'url' => null]],
            $name === 'portal.homework' => [['label' => 'Homework', 'url' => null]],

            default => [['label' => $title, 'url' => null]],
        };
    }

    private static function trail(string $moduleLabel, string $indexRoute, string $name, array $labels, ?array $override = null): array
    {
        $crumbs = [
            ['label' => $moduleLabel, 'url' => $name === $indexRoute ? null : self::safeRoute($indexRoute)],
        ];

        if ($override) {
            return array_merge($crumbs, $override);
        }

        if ($name !== $indexRoute) {
            $crumbs[] = ['label' => $labels[$name] ?? $moduleLabel, 'url' => null];
        }

        return $crumbs;
    }

    private static function importPreviewFallback(Request $request): string
    {
        $batch = $request->route('batch');
        $module = is_object($batch) ? ($batch->module ?? null) : null;

        if (is_string($module) && $module !== '' && Route::has('imports.create')) {
            return route('imports.create', $module, false);
        }

        return self::safeRoute('imports.history');
    }

    private static function importModuleIndex(string $module): string
    {
        return match ($module) {
            'students' => self::safeRoute('students.index'),
            'teachers', 'staff' => self::safeRoute('teachers.index'),
            'parents' => self::safeRoute('parents.index'),
            'classes' => self::safeRoute('classes.index'),
            'sections' => self::safeRoute('sections.index'),
            'subjects' => self::safeRoute('subjects.index'),
            'fees', 'payments' => self::safeRoute('fees.index'),
            'attendance' => self::safeRoute('attendance.index'),
            'questions' => self::safeRoute('online-exams.index'),
            'question_bank' => self::safeRoute('ai.teacher'),
            'timetable' => self::safeRoute('timetable.index'),
            default => self::safeRoute('imports.history'),
        };
    }

    private static function modelRoute(string $showRoute, string $parameter, string $indexRoute): string
    {
        $value = request()->route($parameter);
        if ($value && Route::has($showRoute)) {
            return route($showRoute, $value, false);
        }

        return self::safeRoute($indexRoute);
    }

    private static function resolveFallback(string $fallback): ?string
    {
        if (str_starts_with($fallback, '/')) {
            return self::normalizeUri($fallback);
        }

        if (Route::has($fallback)) {
            return route($fallback, [], false);
        }

        return null;
    }

    private static function safeRoute(string $name): string
    {
        return Route::has($name) ? route($name, [], false) : '/dashboard';
    }

    private static function safeReferer(Request $request, string $current): ?string
    {
        $referer = $request->headers->get('referer');
        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $parts = parse_url($referer);
        if (! is_array($parts)) {
            return null;
        }

        $host = $parts['host'] ?? null;
        if ($host && strcasecmp($host, $request->getHost()) !== 0) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return self::usablePrevious(self::normalizeUri($path.$query), $current);
    }

    private static function usablePrevious(?string $uri, string $current): ?string
    {
        if ($uri === null || $uri === $current || self::pathOf($uri) === self::pathOf($current)) {
            return null;
        }

        return $uri;
    }

    private static function normalizeUri(?string $uri): ?string
    {
        if (! is_string($uri) || $uri === '') {
            return null;
        }

        if (str_starts_with($uri, 'http://') || str_starts_with($uri, 'https://')) {
            $parts = parse_url($uri);
            if (! is_array($parts)) {
                return null;
            }
            $uri = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        }

        if (! str_starts_with($uri, '/') || str_starts_with($uri, '//')) {
            return null;
        }

        $path = self::pathOf($uri);
        if (in_array($path, ['/login', '/logout', '/'], true)) {
            return null;
        }

        return $uri;
    }

    private static function pathOf(string $uri): string
    {
        return parse_url($uri, PHP_URL_PATH) ?: '/';
    }

    private static function lastIndexByPath(array $stack, string $path): ?int
    {
        for ($i = count($stack) - 1; $i >= 0; $i--) {
            if (self::pathOf($stack[$i]) === $path) {
                return $i;
            }
        }

        return null;
    }

    private static function stack(): array
    {
        $stack = session(self::SESSION_KEY, []);

        return is_array($stack) ? array_values(array_filter($stack, 'is_string')) : [];
    }

    private static function label(mixed $model, string $method, string $fallback): string
    {
        if (is_object($model) && method_exists($model, $method)) {
            $value = $model->{$method}();

            return is_string($value) && $value !== '' ? $value : $fallback;
        }

        if (is_object($model) && isset($model->{$method}) && is_string($model->{$method})) {
            return $model->{$method};
        }

        return $fallback;
    }
}
