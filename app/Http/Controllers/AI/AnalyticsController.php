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

        if ($request->user()->hasRole('student')) {
            abort_unless($request->user()->student, 403);
            if ($request->filled('student_id') && (int) $request->student_id !== (int) $request->user()->student->id) {
                abort(403);
            }
            $student = $students->first();
        } else {
            $student = $request->student_id
                ? $students->firstWhere('id', (int) $request->student_id)
                : $students->first();

            abort_if($request->student_id && ! $student, 403);
        }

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

        if ($user->hasRole('student')) {
            abort_unless($user->student, 403);

            return collect([$user->student()->with(['schoolClass', 'section'])->first()]);
        }

        if ($user->hasRole('parent')) {
            abort_unless($user->parentGuardian, 403);

            return $user->parentGuardian->students()->with(['schoolClass', 'section'])->orderBy('first_name')->get();
        }

        if ($user->hasRole('teacher') && $user->teacher) {
            $classIds = $user->teacher->classSections()->pluck('school_class_id');
            $taught = \Illuminate\Support\Facades\DB::table('class_subject')->where('teacher_id', $user->teacher->id)->pluck('school_class_id');

            return Student::query()->whereIn('school_class_id', $classIds->merge($taught)->unique())->where('status', 'active')->orderBy('first_name')->get();
        }

        return Student::query()->where('status', 'active')->orderBy('first_name')->get();
    }
}
