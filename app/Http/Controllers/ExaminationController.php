<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ExamResult;
use App\Models\Examination;
use App\Models\ExaminationSubject;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\WhatsappMessage;
use App\Services\ResultService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function __construct(private ResultService $results)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectPortalUser($request)) {
            return $redirect;
        }

        $exams = Examination::query()
            ->with('academicSession')
            ->withCount('subjects')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('exams.index', [
            'exams' => $exams,
            'sessions' => AcademicSession::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:term,midterm,final,quiz'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $exam = Examination::query()->create($data + ['status' => 'scheduled']);

        return redirect()->route('exams.show', $exam)->with('success', 'Examination created.');
    }

    public function print(Request $request, Examination $exam): View|RedirectResponse
    {
        if ($redirect = $this->redirectPortalUser($request)) {
            return $redirect;
        }

        $exam->load(['academicSession', 'subjects.schoolClass', 'subjects.subject', 'results.student.schoolClass']);

        return view('print.exam', compact('exam'));
    }

    public function show(Request $request, Examination $exam): View|RedirectResponse
    {
        if ($redirect = $this->redirectPortalUser($request)) {
            return $redirect;
        }

        $exam->load(['academicSession', 'subjects.schoolClass', 'subjects.subject', 'results.student.schoolClass']);

        return view('exams.show', [
            'exam' => $exam,
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
        ]);
    }

    public function storeSubject(Request $request, Examination $exam): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'exam_date' => ['nullable', 'date'],
            'start_time' => ['nullable'],
            'duration_minutes' => ['nullable', 'integer', 'min:15'],
            'total_marks' => ['required', 'numeric', 'min:1'],
            'passing_marks' => ['required', 'numeric', 'min:0'],
        ]);

        ExaminationSubject::query()->updateOrCreate(
            [
                'examination_id' => $exam->id,
                'school_class_id' => $data['school_class_id'],
                'subject_id' => $data['subject_id'],
            ],
            $data
        );

        return back()->with('success', 'Examination subject saved.');
    }

    public function marks(Examination $exam, ExaminationSubject $examSubject): View
    {
        abort_unless($examSubject->examination_id === $exam->id, 404);

        $students = Student::query()
            ->where('school_class_id', $examSubject->school_class_id)
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->get();

        $marks = Mark::query()
            ->where('examination_subject_id', $examSubject->id)
            ->get()
            ->keyBy('student_id');

        return view('exams.marks', compact('exam', 'examSubject', 'students', 'marks'));
    }

    public function storeMarks(Request $request, Examination $exam, ExaminationSubject $examSubject): RedirectResponse
    {
        abort_unless($examSubject->examination_id === $exam->id, 404);

        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*.obtained_marks' => ['nullable', 'numeric', 'min:0'],
            'marks.*.is_absent' => ['nullable', 'boolean'],
            'marks.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($data['marks'] as $studentId => $row) {
            $absent = ! empty($row['is_absent']);
            $obtained = $absent ? null : ($row['obtained_marks'] ?? null);

            if (! $absent && $obtained !== null && $obtained > (float) $examSubject->total_marks) {
                return back()->with('error', 'Obtained marks cannot exceed total marks.');
            }

            Mark::query()->updateOrCreate(
                [
                    'examination_subject_id' => $examSubject->id,
                    'student_id' => $studentId,
                ],
                [
                    'obtained_marks' => $obtained,
                    'is_absent' => $absent,
                    'remarks' => $row['remarks'] ?? null,
                    'entered_by' => auth()->id(),
                ]
            );
        }

        return back()->with('success', 'Marks saved.');
    }

    public function generateResults(Examination $exam): RedirectResponse
    {
        $count = $this->results->generate($exam);
        $exam->update(['status' => 'completed']);

        return back()->with('success', $count.' result record(s) generated.');
    }

    public function publishResults(Examination $exam): RedirectResponse
    {
        ExamResult::query()->where('examination_id', $exam->id)->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
        $exam->update(['status' => 'published']);
        $this->queueResultNotices($exam);

        return back()->with('success', 'Results published. Parent WhatsApp summaries were queued for approval.');
    }

    private function queueResultNotices(Examination $exam): void
    {
        $whatsapp = app(WhatsAppService::class);
        $results = ExamResult::query()->with('student.parentGuardian')->where('examination_id', $exam->id)->get();

        foreach ($results as $result) {
            $parent = $result->student?->parentGuardian;
            if (! $parent?->phone) {
                continue;
            }

            $alreadyQueued = WhatsappMessage::query()
                ->where('related_type', ExamResult::class)
                ->where('related_id', $result->id)
                ->exists();

            if ($alreadyQueued) {
                continue;
            }

            $whatsapp->queue([
                'to_phone' => $parent->phone,
                'recipient_name' => $parent->fullName(),
                'category' => 'result',
                'template' => 'result_published',
                'body' => 'Result published for '.$result->student?->fullName().' in '.$exam->name.': '.$result->percentage.'% ('.$result->grade.'). Sign in to the parent portal for the detailed mark sheet.',
                'related_type' => ExamResult::class,
                'related_id' => $result->id,
            ]);
        }
    }

    private function redirectPortalUser(Request $request): ?RedirectResponse
    {
        if ($request->user()->hasPermission('exams.manage')) {
            return null;
        }

        if ($request->user()->hasRole(['student', 'parent'])) {
            return redirect()->route('portal.results');
        }

        abort(403);
    }
}
