<?php

namespace App\Services;

use App\Models\ClassSection;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

class StudentAccess
{
    public function studentsFor(User $user): Collection
    {
        if ($user->hasPermission('communication.manage') || $user->hasPermission('discipline.manage') || $user->hasRole(['super_admin', 'school_admin', 'principal'])) {
            return Student::query()->where('status', 'active')->orderBy('first_name')->get();
        }

        if ($user->hasRole('parent') && $user->parentGuardian) {
            return $user->parentGuardian->students()->where('status', 'active')->get();
        }

        if ($user->hasRole('teacher') && $user->teacher) {
            $classIds = ClassSection::query()->where('class_teacher_id', $user->teacher->id)->pluck('school_class_id')
                ->merge($user->teacher->id ? \Illuminate\Support\Facades\DB::table('class_subject')->where('teacher_id', $user->teacher->id)->pluck('school_class_id') : collect())
                ->unique();

            return Student::query()->whereIn('school_class_id', $classIds)->where('status', 'active')->get();
        }

        if ($user->hasRole('student') && $user->student) {
            return collect([$user->student]);
        }

        return collect();
    }

    public function canAccess(User $user, Student $student): bool
    {
        return $this->studentsFor($user)->contains('id', $student->id);
    }
}
