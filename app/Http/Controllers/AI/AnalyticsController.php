<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AI\StudentAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request, StudentAnalysisService $analysis): View
    {
        $students = $this->visibleStudents($request);
        $student = $request->student_id
            ? $students->firstWhere('id', (int) $request->student_id)
            : $students->first();

        abort_if($request->student_id && ! $student, 403);

        $canSeeSupport = $request->user()->hasPermission('students.view')
            && ! $request->user()->hasRole(['student', 'parent']);

        return view('ai.analytics', [
            'students' => $students,
            'student' => $student,
            'analysis' => $student ? $analysis->analyze($student) : null,
            'support' => $canSeeSupport ? $analysis->supportList($students->pluck('id')) : collect(),
        ]);
    }

    private function visibleStudents(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('student') && $user->student) {
            return collect([$user->student]);
        }

        if ($user->hasRole('parent') && $user->parentGuardian) {
            return $user->parentGuardian->students;
        }

        if ($user->hasRole('teacher') && $user->teacher) {
            $classIds = $user->teacher->classSections()->pluck('school_class_id');
            $taught = \Illuminate\Support\Facades\DB::table('class_subject')->where('teacher_id', $user->teacher->id)->pluck('school_class_id');

            return Student::query()->whereIn('school_class_id', $classIds->merge($taught)->unique())->where('status', 'active')->orderBy('first_name')->get();
        }

        return Student::query()->where('status', 'active')->orderBy('first_name')->get();
    }
}
