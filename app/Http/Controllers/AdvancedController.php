<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Branch;
use App\Models\DatabaseBackup;
use App\Models\SmsMessage;
use App\Models\Student;
use App\Services\QrAttendanceService;
use App\Services\SmsService;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class AdvancedController extends Controller
{
    public function index(SmsService $sms): View
    {
        return view('advanced.index', [
            'branches' => Branch::query()->latest()->get(),
            'devices' => BiometricDevice::query()->latest()->get(),
            'logs' => BiometricLog::query()->with('student')->latest()->limit(15)->get(),
            'smsConfigured' => $sms->configured(),
            'smsMessages' => SmsMessage::query()->latest()->limit(15)->get(),
            'backups' => DatabaseBackup::query()->latest()->get(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'audits' => ActivityLog::query()->with('user')->latest()->limit(25)->get(),
        ]);
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        Branch::query()->create($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', SchoolUnique::rule('branches', 'code')],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:180'],
        ]) + ['status' => 'active']);

        return back()->with('success', 'Branch saved.');
    }

    public function assignBranch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);
        Student::query()->where('id', $data['student_id'])->update(['branch_id' => $data['branch_id']]);

        return back()->with('success', 'Student assigned to branch.');
    }

    public function issueQr(Request $request, QrAttendanceService $qr): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'exists:students,id']]);
        $token = $qr->issue(Student::query()->findOrFail($data['student_id']));

        return back()->with('success', 'QR token issued. Store this value securely: '.$token);
    }

    public function scanQr(Request $request, QrAttendanceService $qr): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'attendance_date' => ['required', 'date'],
        ]);

        try {
            $qr->scan($data['token'], $data['attendance_date']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'QR attendance recorded.');
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'device_code' => ['required', 'string', 'max:50', SchoolUnique::rule('biometric_devices', 'device_code')],
            'location' => ['nullable', 'string', 'max:120'],
        ]);
        $secret = Str::random(32);
        BiometricDevice::query()->create($data + [
            'secret_hash' => Hash::make($secret),
            'status' => 'active',
        ]);

        return back()->with('success', 'Device saved. Device secret (shown once): '.$secret);
    }

    public function sendSms(Request $request, SmsService $sms): RedirectResponse
    {
        $data = $request->validate([
            'to_phone' => ['required', 'string', 'max:30'],
            'body' => ['required', 'string', 'max:500'],
        ]);
        $message = $sms->send($data['to_phone'], $data['body']);

        return back()->with($message->status === 'sent' ? 'success' : 'error', 'SMS status: '.$message->status);
    }

    public function backup(Request $request): RedirectResponse
    {
        Artisan::call('erp:backup', ['--user' => $request->user()->id]);

        return back()->with('success', trim(Artisan::output()) ?: 'Backup created.');
    }

    public function downloadBackup(DatabaseBackup $backup)
    {
        abort_unless(auth()->user()?->hasPermission('settings.backup'), 403);
        abort_unless(Storage::disk('local')->exists($backup->disk_path), 404);

        return Storage::disk('local')->download($backup->disk_path, $backup->filename);
    }
}
