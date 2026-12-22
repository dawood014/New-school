<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\WhatsappMessage;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasPermission('attendance.manage')) {
            if ($request->user()->hasRole(['student', 'parent'])) {
                return redirect()->route('portal.attendance');
            }

            abort(403);
        }

        $date = $request->input('date', now()->toDateString());
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');

        $students = collect();
        $existing = collect();

        if ($classId && $sectionId) {
            $students = Student::query()
                ->where('school_class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('status', 'active')
                ->orderBy('roll_no')
                ->get();

            $existing = Attendance::query()
                ->whereDate('attendance_date', $date)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        $month = $request->input('month', now()->format('Y-m'));
        $summary = Attendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereBetween('attendance_date', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('attendance.index', [
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'students' => $students,
            'existing' => $existing,
            'date' => $date,
            'classId' => $classId,
            'sectionId' => $sectionId,
            'summary' => $summary,
            'month' => $month,
            'recent' => Attendance::query()->with('student')->latest('attendance_date')->limit(25)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:present,absent,late,leave'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $session = AcademicSession::current();

        DB::transaction(function () use ($data, $session) {
            foreach ($data['records'] as $studentId => $record) {
                Attendance::query()->updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'attendance_date' => $data['attendance_date'],
                    ],
                    [
                        'academic_session_id' => $session?->id,
                        'school_class_id' => $data['school_class_id'],
                        'section_id' => $data['section_id'],
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => auth()->id(),
                    ]
                );
            }
        });

        $this->queueAbsenceNotices($data['attendance_date'], array_keys($data['records']));

        return back()->with('success', 'Attendance saved. Absence notices, if any, were queued for WhatsApp approval.');
    }

    private function queueAbsenceNotices(string $date, array $studentIds): void
    {
        $whatsapp = app(WhatsAppService::class);
        $absent = Attendance::query()
            ->with('student.parentGuardian')
            ->whereDate('attendance_date', $date)
            ->whereIn('student_id', $studentIds)
            ->where('status', 'absent')
            ->get();

        foreach ($absent as $record) {
            $parent = $record->student?->parentGuardian;
            if (! $parent?->phone) {
                continue;
            }

            $alreadyQueued = WhatsappMessage::query()
                ->where('related_type', Attendance::class)
                ->where('related_id', $record->id)
                ->exists();

            if ($alreadyQueued) {
                continue;
            }

            $whatsapp->queue([
                'to_phone' => $parent->phone,
                'recipient_name' => $parent->fullName(),
                'category' => 'attendance',
                'template' => 'attendance_absent',
                'body' => $record->student?->fullName().' was marked absent on '.$date.'. Contact the school office if this is unexpected.',
                'related_type' => Attendance::class,
                'related_id' => $record->id,
            ]);
        }
    }
}
