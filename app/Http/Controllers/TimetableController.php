<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableSlot;
use App\Services\TimetableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(private TimetableService $timetable)
    {
    }

    public function index(Request $request): View
    {
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $session = AcademicSession::current();

        $slots = TimetableSlot::query()
            ->with(['subject', 'teacher', 'schoolClass', 'section'])
            ->when($session, function ($q) use ($session) {
                $q->where(function ($inner) use ($session) {
                    $inner->where('academic_session_id', $session->id)->orWhereNull('academic_session_id');
                });
            })
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $editSlot = $request->filled('edit')
            ? TimetableSlot::query()->find($request->integer('edit'))
            : null;

        return view('timetable.index', [
            'slots' => $slots,
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'session' => $session,
            'classId' => $classId,
            'sectionId' => $sectionId,
            'editSlot' => $editSlot,
            'days' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'start_time' => ['required'],
            'end_time' => ['required', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $session = AcademicSession::current();
        if (! $session) {
            return back()->with('error', 'Create a current academic session first.');
        }

        $data['academic_session_id'] = $session->id;
        $conflict = $this->timetable->conflictMessage($data);
        if ($conflict) {
            return back()->with('error', $conflict)->withInput();
        }

        TimetableSlot::query()->create($data);

        return redirect()->route('timetable.index', [
            'class_id' => $data['school_class_id'],
            'section_id' => $data['section_id'],
        ])->with('success', 'Timetable slot added.');
    }

    public function update(Request $request, TimetableSlot $slot): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'start_time' => ['required'],
            'end_time' => ['required', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $data['academic_session_id'] = $slot->academic_session_id ?: AcademicSession::current()?->id;
        $conflict = $this->timetable->conflictMessage($data, $slot->id);
        if ($conflict) {
            return back()->with('error', $conflict)->withInput();
        }

        $slot->update($data);

        return redirect()->route('timetable.index', [
            'class_id' => $data['school_class_id'],
            'section_id' => $data['section_id'],
        ])->with('success', 'Timetable slot updated.');
    }

    public function destroy(TimetableSlot $slot): RedirectResponse
    {
        $slot->delete();

        return back()->with('success', 'Timetable slot removed.');
    }
}
