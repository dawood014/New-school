<?php

namespace Tests\Feature;

use App\Models\CommunicationThread;
use App\Models\DisciplineReward;
use App\Models\Notice;
use App\Models\NoticeNotification;
use App\Models\SchoolEvent;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditRepairTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_admin_modules_save_and_display_records(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->post('/discipline/rewards', [
            'student_id' => $student->id,
            'title' => 'Science Fair Winner',
            'description' => 'First place',
            'awarded_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->actingAs($admin)->get('/discipline')->assertOk()->assertSee('Science Fair Winner');
        $this->assertSame(1, DisciplineReward::query()->count());

        $starts = now()->addDays(3)->setTime(9, 0);
        $this->actingAs($admin)->post('/events', [
            'title' => 'Parent Meeting',
            'type' => 'meeting',
            'starts_at' => $starts->format('Y-m-d H:i:s'),
            'ends_at' => $starts->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $this->actingAs($admin)->get('/events?view=month&date='.$starts->toDateString())
            ->assertOk()
            ->assertSee('Parent Meeting');
        $this->assertSame(1, SchoolEvent::query()->where('title', 'Parent Meeting')->count());

        $this->actingAs($admin)->post('/notices', [
            'title' => 'Exam timetable',
            'body' => 'The exam timetable is published.',
            'audience' => 'all',
            'is_published' => 1,
            'notify' => 1,
        ])->assertRedirect();
        $notice = Notice::query()->where('title', 'Exam timetable')->firstOrFail();
        $this->assertTrue(NoticeNotification::query()->where('notice_id', $notice->id)->exists());
        $this->actingAs($admin)->put('/notices/'.$notice->id, [
            'title' => 'Updated exam timetable',
            'body' => 'The exam timetable is published.',
            'audience' => 'all',
            'is_published' => 1,
        ])->assertRedirect();
        $this->actingAs($admin)->get('/notices')->assertOk()->assertSee('Updated exam timetable');
    }

    public function test_communication_allows_students_without_parent_login(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->create([
            'school_id' => $admin->school_id,
            'academic_session_id' => Student::query()->value('academic_session_id'),
            'school_class_id' => Student::query()->value('school_class_id'),
            'section_id' => Student::query()->value('section_id'),
            'admission_no' => 'ADM-NPARENT-1',
            'first_name' => 'Noor',
            'last_name' => 'Khan',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/communication/threads', [
            'student_id' => $student->id,
            'subject' => 'Welcome',
            'body' => 'Please contact the office.',
        ])->assertRedirect();

        $this->assertNull(CommunicationThread::query()->where('student_id', $student->id)->value('parent_user_id'));
        $this->actingAs($admin)->get('/communication')->assertOk()->assertSee('no parent login');
    }

    public function test_teacher_cannot_manage_all_staff_attendance(): void
    {
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $staff = Teacher::query()->where('status', 'active')->firstOrFail();

        $this->actingAs($teacher)->get('/staff-attendance')->assertForbidden();
        $this->actingAs($teacher)->post('/staff-attendance', [
            'attendance_date' => now()->toDateString(),
            'records' => [$staff->id => ['status' => 'present']],
        ])->assertForbidden();

        $this->actingAs($admin)->post('/staff-attendance', [
            'attendance_date' => now()->toDateString(),
            'records' => [$staff->id => ['status' => 'late', 'remarks' => 'Traffic']],
        ])->assertRedirect();

        $this->actingAs($admin)->get('/staff-attendance?date='.now()->toDateString())
            ->assertOk()
            ->assertSee('Traffic');
        $this->assertSame('late', StaffAttendance::query()->where('teacher_id', $staff->id)->value('status'));

        $this->actingAs($teacher)->get('/portal/attendance')->assertOk()->assertSee('My Attendance');
    }

    public function test_student_and_parent_cannot_see_school_wide_support_list(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $parent = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();
        $other = Student::query()->where('id', '!=', $student->student->id)->first();
        $unrelated = Student::query()
            ->whereNotIn('id', $parent->parentGuardian->students()->pluck('id'))
            ->first();

        $this->actingAs($student)->get('/ai/analytics')->assertOk()->assertDontSee('Students who need academic support');
        $this->actingAs($parent)->get('/ai/analytics')->assertOk()->assertDontSee('Students who need academic support');

        if ($other) {
            $this->actingAs($student)->get('/ai/analytics?student_id='.$other->id)->assertForbidden();
        }
        if ($unrelated) {
            $this->actingAs($parent)->get('/ai/analytics?student_id='.$unrelated->id)->assertForbidden();
        }
    }

    public function test_accountant_and_teacher_cannot_import_students(): void
    {
        $accountant = User::query()->where('email', 'accountant@schoolerp.local')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();

        $this->actingAs($accountant)->get('/students')->assertOk()->assertDontSee('Import Excel / Bulk Upload');
        $this->actingAs($accountant)->get('/imports/students/create')->assertForbidden();
        $this->actingAs($teacher)->get('/imports/students/create')->assertForbidden();
        $this->actingAs($accountant)->get('/reports/fees')->assertOk()->assertSee('Filter fee records');
    }

    public function test_student_password_reset_does_not_expose_hash(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->whereNotNull('user_id')->firstOrFail();

        $response = $this->actingAs($admin)->post('/students/'.$student->id.'/reset-password');
        $response->assertRedirect()->assertSessionHas('success')->assertSessionHas('generated_password');
        $plain = session('generated_password');
        $hash = $student->user()->first()->password;
        $this->assertNotSame($plain, $hash);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($plain, $hash));
        $this->actingAs($admin)->get('/students/'.$student->id)->assertOk()->assertSee('Reset password')->assertDontSee($hash);
    }
}
