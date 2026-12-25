<?php

namespace App\Http\Controllers;

use App\Models\StaffAttendance;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        abort_if($request->user()->hasRole('teacher'), 403, 'Teachers can only view their own attendance from My Attendance.');

        $date = $request->input('date', now()->toDateString());
        $teachers = Teacher::query()
            ->where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('employee_id')
            ->get()
            ->unique('id')
            ->values();
        $existing = StaffAttendance::query()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy(fn (StaffAttendance $row) => (int) $row->teacher_id);

        return view('attendance.staff', compact('teachers', 'existing', 'date'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasRole('teacher'), 403, 'Teachers cannot save attendance for all teachers.');

        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:present,absent,late,leave'],
            'records.*.check_in' => ['nullable', 'date_format:H:i'],
            'records.*.check_out' => ['nullable', 'date_format:H:i'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($data['records'] as $teacherId => $record) {
            StaffAttendance::query()->updateOrCreate(
                [
                    'teacher_id' => $teacherId,
                    'attendance_date' => $data['attendance_date'],
                ],
                [
                    'status' => $record['status'],
                    'check_in' => $record['check_in'] ?? null,
                    'check_out' => $record['check_out'] ?? null,
                    'remarks' => $record['remarks'] ?? null,
                    'marked_by' => auth()->id(),
                ]
            );
        }

        return redirect()->route('staff-attendance.index', ['date' => $data['attendance_date']])->with('success', 'Teacher attendance saved.');
    }
}
