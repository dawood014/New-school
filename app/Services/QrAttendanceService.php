<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentQrToken;
use Illuminate\Support\Str;
use InvalidArgumentException;

class QrAttendanceService
{
    public function issue(Student $student): string
    {
        StudentQrToken::query()->where('student_id', $student->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $plain = Str::random(40);
        StudentQrToken::query()->create([
            'student_id' => $student->id,
            'token_hash' => hash('sha256', $plain),
        ]);

        return $plain;
    }

    public function scan(string $token, string $date): Attendance
    {
        $record = StudentQrToken::query()->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->first();
        if (! $record) {
            throw new InvalidArgumentException('This QR code is invalid or has been revoked.');
        }

        $student = Student::query()->findOrFail($record->student_id);
        $existing = Attendance::query()->where('student_id', $student->id)->whereDate('attendance_date', $date)->first();
        if ($existing) {
            throw new InvalidArgumentException('Attendance is already marked for this student today.');
        }

        return Attendance::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id ?: AcademicSession::current()?->id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'attendance_date' => $date,
            'status' => 'present',
            'remarks' => 'QR scan',
            'marked_by' => auth()->id(),
        ]);
    }
}
