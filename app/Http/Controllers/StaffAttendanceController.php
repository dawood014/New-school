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
        $date = $request->input('date', now()->toDateString());
        $teachers = Teacher::query()->where('status', 'active')->orderBy('first_name')->get();
        $existing = StaffAttendance::query()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('teacher_id');

        return view('attendance.staff', compact('teachers', 'existing', 'date'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:present,absent,late,leave'],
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
                    'remarks' => $record['remarks'] ?? null,
                    'marked_by' => auth()->id(),
                ]
            );
        }

        return back()->with('success', 'Teacher attendance saved.');
    }
}
