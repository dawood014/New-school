<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\Homework;
use App\Models\OnlineExamResult;
use App\Models\Student;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function profile(): View
    {
        $user = auth()->user()->load(['student.schoolClass', 'student.section', 'teacher', 'parentGuardian.students.schoolClass']);

        return view('portal.profile', compact('user'));
    }

    public function attendance(): View
    {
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

    public function fees(): View
    {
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
        $students = $this->relatedStudents();
        $homeworks = Homework::query()
            ->with(['subject', 'schoolClass'])
            ->whereIn('school_class_id', $students->pluck('school_class_id'))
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
}
