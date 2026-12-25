<?php

namespace App\Policies;

use App\Models\OnlineExam;
use App\Models\User;

class OnlineExamPolicy
{
    public function manage(User $user, OnlineExam $exam): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($user->school_id && $exam->school_id && (int) $user->school_id !== (int) $exam->school_id) {
            return false;
        }

        if ($user->hasPermission('online_exams.manage') && ! $user->hasRole('teacher')) {
            return true;
        }

        return $user->hasRole('teacher')
            && $exam->type === 'quiz'
            && (int) $exam->created_by === (int) $user->id;
    }
}
