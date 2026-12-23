<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Services\QrAttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_qr_scan_marks_attendance_once_and_api_login_returns_token(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();
        $token = app(QrAttendanceService::class)->issue($student);

        $this->actingAs($admin)->post('/advanced/qr/scan', [
            'token' => $token,
            'attendance_date' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, Attendance::query()->where('student_id', $student->id)->count());

        $this->actingAs($admin)->post('/advanced/qr/scan', [
            'token' => $token,
            'attendance_date' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('error');

        $this->postJson('/api/mobile/login', [
            'email' => 'student@schoolerp.local',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token']);
    }
}
