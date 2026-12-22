<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Notice;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;

class BulkActionService
{
    public function handle(string $module, string $action, array $ids, User $user, ?string $message = null): string
    {
        $ids = array_values(array_unique(array_filter($ids)));
        abort_if($ids === [], 422, 'Select at least one record.');

        return match ($module) {
            'students' => $this->students($action, $ids, $user, $message),
            'parents' => $this->parents($action, $ids, $user, $message),
            'teachers' => $this->teachers($action, $ids, $user),
            'classes' => $this->classes($action, $ids, $user),
            'subjects' => $this->subjects($action, $ids, $user),
            'users' => $this->users($action, $ids, $user),
            default => abort(404),
        };
    }

    public function exportRows(string $module, array $ids): array
    {
        return match ($module) {
            'students' => Student::query()->with(['schoolClass', 'section'])->whereIn('id', $ids)->get()->map(fn (Student $student) => [
                $student->admission_no, $student->fullName(), $student->schoolClass?->name, $student->section?->name, $student->status,
            ])->all(),
            'parents' => ParentGuardian::query()->whereIn('id', $ids)->get()->map(fn (ParentGuardian $parent) => [
                $parent->fullName(), $parent->phone, $parent->email, $parent->relation, $parent->status ?? 'active',
            ])->all(),
            'teachers' => Teacher::query()->whereIn('id', $ids)->get()->map(fn (Teacher $teacher) => [
                $teacher->employee_id, $teacher->fullName(), $teacher->email, $teacher->status,
            ])->all(),
            'classes' => SchoolClass::query()->whereIn('id', $ids)->get()->map(fn (SchoolClass $class) => [
                $class->name, $class->status, $class->students()->count(),
            ])->all(),
            'subjects' => Subject::query()->whereIn('id', $ids)->get()->map(fn (Subject $subject) => [
                $subject->code, $subject->name, $subject->type,
            ])->all(),
            'users' => User::query()->whereIn('id', $ids)->get()->map(fn (User $user) => [
                $user->name, $user->email, $user->status,
            ])->all(),
            default => [],
        };
    }

    public function exportHeadings(string $module): array
    {
        return match ($module) {
            'students' => ['Admission No', 'Name', 'Class', 'Section', 'Status'],
            'parents' => ['Name', 'Phone', 'Email', 'Relation', 'Status'],
            'teachers' => ['Employee ID', 'Name', 'Email', 'Status'],
            'classes' => ['Class', 'Status', 'Students'],
            'subjects' => ['Code', 'Name', 'Type'],
            'users' => ['Name', 'Email', 'Status'],
            default => ['ID'],
        };
    }

    private function students(string $action, array $ids, User $user, ?string $message): string
    {
        abort_unless($user->hasPermission('students.manage') || ($action === 'export' && $user->hasPermission('students.view')), 403);
        abort_if($action === 'delete', 403, 'Student records cannot be deleted in bulk.');

        $students = Student::query()->whereIn('id', $ids)->get();

        if (in_array($action, ['activate', 'deactivate'], true)) {
            $status = $action === 'activate' ? 'active' : 'withdrawn';
            Student::query()->whereIn('id', $ids)->update(['status' => $status]);
            ActivityLog::record('students.bulk_'.$action, 'Updated '.count($ids).' student records');

            return count($ids).' student(s) marked '.$status.'.';
        }

        if ($action === 'notify') {
            abort_unless(filled($message), 422, 'Enter a notification message.');
            Notice::query()->create([
                'title' => 'Student notification',
                'body' => $message."\n\nStudents: ".$students->map->fullName()->join(', '),
                'audience' => 'students',
                'is_published' => true,
                'published_at' => now(),
                'created_by' => $user->id,
            ]);

            return 'Notification published for the selected students.';
        }

        abort(422, 'Unsupported bulk action.');
    }

    private function parents(string $action, array $ids, User $user, ?string $message): string
    {
        abort_unless($user->hasPermission('parents.manage') || ($action === 'export' && $user->hasPermission('parents.view')), 403);
        abort_if($action === 'delete', 403, 'Parent records cannot be deleted in bulk.');

        if (in_array($action, ['activate', 'deactivate'], true)) {
            $status = $action === 'activate' ? 'active' : 'inactive';
            ParentGuardian::query()->whereIn('id', $ids)->update(['status' => $status]);
            ActivityLog::record('parents.bulk_'.$action, 'Updated '.count($ids).' parent records');

            return count($ids).' parent(s) marked '.$status.'.';
        }

        if ($action === 'notify') {
            abort_unless(filled($message), 422, 'Enter a notification message.');
            $parents = ParentGuardian::query()->whereIn('id', $ids)->get();
            Notice::query()->create([
                'title' => 'Parent notification',
                'body' => $message."\n\nParents: ".$parents->map->fullName()->join(', '),
                'audience' => 'parents',
                'is_published' => true,
                'published_at' => now(),
                'created_by' => $user->id,
            ]);

            return 'Notification published for the selected parents.';
        }

        abort(422, 'Unsupported bulk action.');
    }

    private function teachers(string $action, array $ids, User $user): string
    {
        abort_unless($user->hasPermission('teachers.manage'), 403);

        if (in_array($action, ['activate', 'deactivate'], true)) {
            Teacher::query()->whereIn('id', $ids)->update(['status' => $action === 'activate' ? 'active' : 'inactive']);

            return count($ids).' teacher(s) updated.';
        }

        if ($action === 'delete') {
            Teacher::query()->whereIn('id', $ids)->delete();

            return count($ids).' teacher(s) archived.';
        }

        abort(422, 'Unsupported bulk action.');
    }

    private function classes(string $action, array $ids, User $user): string
    {
        abort_unless($user->hasPermission('classes.manage'), 403);
        if (in_array($action, ['activate', 'deactivate'], true)) {
            SchoolClass::query()->whereIn('id', $ids)->update(['status' => $action === 'activate' ? 'active' : 'inactive']);

            return count($ids).' class(es) updated.';
        }
        abort(422, 'Unsupported bulk action.');
    }

    private function subjects(string $action, array $ids, User $user): string
    {
        abort_unless($user->hasPermission('subjects.manage'), 403);
        if ($action === 'delete') {
            Subject::query()->whereIn('id', $ids)->delete();

            return count($ids).' subject(s) deleted.';
        }
        abort(422, 'Unsupported bulk action.');
    }

    private function users(string $action, array $ids, User $user): string
    {
        abort_unless($user->hasPermission('users.manage'), 403);
        $ids = array_values(array_diff($ids, [$user->id]));
        if (in_array($action, ['activate', 'deactivate'], true)) {
            User::query()->whereIn('id', $ids)->update(['status' => $action === 'activate' ? 'active' : 'inactive']);

            return count($ids).' user(s) updated.';
        }
        abort(422, 'Unsupported bulk action.');
    }
}
