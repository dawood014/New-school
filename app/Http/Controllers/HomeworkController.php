<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeworkController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $query = Homework::query()->with(['schoolClass', 'section', 'subject', 'teacher'])->latest();

        if ($user->hasRole('student') && $user->student) {
            $query->where('school_class_id', $user->student->school_class_id)
                ->where('section_id', $user->student->section_id);
        }

        if ($user->hasRole('parent') && $user->parentGuardian) {
            $classIds = $user->parentGuardian->students()->pluck('school_class_id');
            $query->whereIn('school_class_id', $classIds);
        }

        $query->when($request->search, fn ($inner, $search) => $inner->where('title', 'like', "%{$search}%"));

        return view('homework.index', [
            'homeworks' => $query->paginate(15)->withQueryString(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'assigned_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:assigned_date'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        $session = AcademicSession::current();
        $data['academic_session_id'] = $session?->id;
        $data['teacher_id'] = auth()->user()->teacher?->id;
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('homework', 'public');
        }
        unset($data['attachment']);

        Homework::query()->create($data);

        return back()->with('success', 'Homework assigned.');
    }

    public function destroy(Homework $homework): RedirectResponse
    {
        $homework->delete();

        return redirect()->route('homework.index')->with('success', 'Homework deleted.');
    }

    public function show(Homework $homework): View
    {
        $this->authorizeHomework($homework);
        $homework->load(['schoolClass', 'section', 'subject', 'teacher', 'submissions.student']);

        return view('homework.show', compact('homework'));
    }

    public function submit(Request $request, Homework $homework): RedirectResponse
    {
        $student = auth()->user()->student;
        abort_unless($student, 403);
        abort_unless(
            (int) $homework->school_class_id === (int) $student->school_class_id
            && (int) $homework->section_id === (int) $student->section_id,
            403
        );

        $data = $request->validate([
            'content' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        HomeworkSubmission::query()->updateOrCreate(
            ['homework_id' => $homework->id, 'student_id' => $student->id],
            [
                'content' => $data['content'],
                'attachment_path' => $request->hasFile('attachment')
                    ? $request->file('attachment')->store('homework-submissions', 'public')
                    : null,
                'submitted_at' => now(),
            ]
        );

        return back()->with('success', 'Homework submitted.');
    }

    public function grade(Request $request, Homework $homework, HomeworkSubmission $submission): RedirectResponse
    {
        abort_unless($submission->homework_id === $homework->id, 404);

        $data = $request->validate([
            'marks' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string'],
        ]);

        $submission->update($data);

        return back()->with('success', 'Submission graded.');
    }

    private function authorizeHomework(Homework $homework): void
    {
        $user = auth()->user();

        if ($user->hasPermission('homework.manage') || $user->hasRole(['super_admin', 'school_admin', 'principal', 'teacher'])) {
            return;
        }

        if ($user->hasRole('student') && $user->student) {
            abort_unless(
                (int) $homework->school_class_id === (int) $user->student->school_class_id
                && (int) $homework->section_id === (int) $user->student->section_id,
                403
            );

            return;
        }

        if ($user->hasRole('parent') && $user->parentGuardian) {
            $allowed = $user->parentGuardian->students()
                ->where('school_class_id', $homework->school_class_id)
                ->where('section_id', $homework->section_id)
                ->exists();
            abort_unless($allowed, 403);

            return;
        }

        abort(403);
    }
}
