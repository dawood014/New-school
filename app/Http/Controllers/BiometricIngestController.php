<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BiometricIngestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_code' => ['required', 'string'],
            'secret' => ['required', 'string'],
            'external_user_id' => ['required', 'string'],
            'punched_at' => ['required', 'date'],
        ]);

        $device = BiometricDevice::query()->where('device_code', $data['device_code'])->where('status', 'active')->first();
        if (! $device || ! Hash::check($data['secret'], $device->secret_hash)) {
            return response()->json(['message' => 'Device authentication failed.'], 401);
        }

        $student = Student::query()->where('admission_no', $data['external_user_id'])->first();
        $log = BiometricLog::query()->firstOrCreate(
            [
                'biometric_device_id' => $device->id,
                'external_user_id' => $data['external_user_id'],
                'punched_at' => $data['punched_at'],
            ],
            [
                'student_id' => $student?->id,
                'status' => $student ? 'matched' : 'unmatched',
            ]
        );

        if ($student && $log->wasRecentlyCreated) {
            Attendance::query()->firstOrCreate(
                [
                    'student_id' => $student->id,
                    'attendance_date' => date('Y-m-d', strtotime($data['punched_at'])),
                ],
                [
                    'academic_session_id' => $student->academic_session_id ?: AcademicSession::current()?->id,
                    'school_class_id' => $student->school_class_id,
                    'section_id' => $student->section_id,
                    'status' => 'present',
                    'remarks' => 'Biometric device '.$device->device_code,
                ]
            );
        }

        $device->update(['last_sync_at' => now()]);

        return response()->json(['status' => $log->status, 'duplicate' => ! $log->wasRecentlyCreated]);
    }
}
