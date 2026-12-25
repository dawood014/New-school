<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\Homework;
use App\Models\OnlineExamResult;
use App\Models\StaffAttendance;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function profile(): RedirectResponse
    {
        $this->authorizePortal(['student', 'parent', 'teacher']);

        return redirect()->route('profile');
    }

    public function attendance(): View
    {
        $this->authorizePortal(['student', 'parent', 'teacher']);

        if (auth()->user()->hasRole('teacher')) {
            $teacher = auth()->user()->teacher;
            abort_unless($teacher, 403);
            $records = StaffAttendance::query()
                ->where('teacher_id', $teacher->id)
                ->latest('attendance_date')
                ->paginate(30);

            return view('portal.teacher-attendance', compact('records'));
        }

        $students = $this->relatedStudents();
        $records = Attendance::query()
            ->with('student')
            ->whereIn('student_id', $students->pluck('id'))
            ->latest('attendance_date')
            ->paginate(30);

        return view('portal.attendance', compact('records', 'students'));
    }

    public function results(): View
    {
        $this->authorizePortal(['student', 'parent', 'teacher']);
        $students = $this->relatedStudents();
        $results = ExamResult::query()
            ->with(['student', 'examination'])
            ->whereIn('student_id', $students->pluck('id'))
            ->where('status', 'published')
            ->latest()
            ->get();

        $onlineResults = OnlineExamResult::query()
            ->with(['student', 'exam.subject'])
            ->whereIn('student_id', $students->pluck('id'))
            ->where('status', 'published')
            ->latest()
            ->get();

        return view('portal.results', compact('results', 'students', 'onlineResults'));
    }

    public function onlineResultPdf(OnlineExamResult $onlineExamResult): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorizePortal(['student', 'parent']);
        $students = $this->relatedStudents();
        abort_unless($students->contains('id', $onlineExamResult->student_id), 403);
        abort_unless($onlineExamResult->status === 'published', 404);

        $onlineExamResult->load(['student', 'exam.subject', 'exam.schoolClass']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('portal.online-result-pdf', ['result' => $onlineExamResult])
            ->download('online-result-'.$onlineExamResult->id.'.pdf');
    }

    public function fees(): View
    {
        $this->authorizePortal(['student', 'parent']);
        $students = $this->relatedStudents();
        $invoices = FeeInvoice::query()
            ->with('student')
            ->whereIn('student_id', $students->pluck('id'))
            ->latest()
            ->get();

        return view('portal.fees', compact('invoices'));
    }

    public function homework(): View
    {
        $this->authorizePortal(['student', 'parent']);
        $students = $this->relatedStudents();
        $homeworks = $students->isEmpty()
            ? collect()
            : Homework::query()
                ->with(['subject', 'schoolClass', 'section'])
                ->where(function ($query) use ($students) {
                    foreach ($students as $student) {
                        $query->orWhere(function ($inner) use ($student) {
                            $inner->where('school_class_id', $student->school_class_id)
                                ->where('section_id', $student->section_id);
                        });
                    }
                })
                ->latest()
                ->get();

        return view('portal.homework', compact('homeworks'));
    }

    private function relatedStudents()
    {
        $user = auth()->user();

        if ($user->student) {
            return collect([$user->student]);
        }

        if ($user->parentGuardian) {
            return $user->parentGuardian->students;
        }

        if ($user->teacher) {
            $classIds = $user->teacher->classSections()->pluck('school_class_id');

            return Student::query()->whereIn('school_class_id', $classIds)->where('status', 'active')->get();
        }

        return Student::query()->where('status', 'active')->limit(0)->get();
    }

    private function authorizePortal(array $roles): void
    {
        abort_unless(auth()->user()?->hasRole($roles), 403);
    }
}
