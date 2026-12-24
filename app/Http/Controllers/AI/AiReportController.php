<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\GeneratedReport;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\AI\ReportGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AiReportController extends Controller
{
    public function index(): View
    {
        return view('ai.reports', [
            'reports' => GeneratedReport::query()->latest()->limit(20)->get(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
        ]);
    }

    public function store(Request $request, ReportGeneratorService $reports): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:student,teacher,attendance,management,fee'],
            'student_id' => ['nullable', 'exists:students,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        if ($data['type'] === 'student' && empty($data['student_id'])) {
            return back()->with('error', 'Select a student for this report.');
        }
        if ($data['type'] === 'teacher' && empty($data['teacher_id'])) {
            return back()->with('error', 'Select a teacher for this report.');
        }

        $report = $reports->generate($data['type'], $data);

        return redirect()->route('ai.reports.show', $report)->with('success', 'Report generated from live school records.');
    }

    public function show(GeneratedReport $report): View
    {
        return view('ai.report-show', compact('report'));
    }

    public function destroy(GeneratedReport $report): RedirectResponse
    {
        $report->delete();

        return redirect()->route('ai.reports')->with('success', 'Generated report deleted.');
    }

    public function pdf(GeneratedReport $report): Response
    {
        if (class_exists(Pdf::class)) {
            return Pdf::loadView('ai.report-pdf', compact('report'))->download('report-'.$report->id.'.pdf');
        }

        return response()->view('ai.report-pdf', compact('report'));
    }
}
