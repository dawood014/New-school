<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_guest_can_submit_and_track_application(): void
    {
        $session = AcademicSession::query()->firstOrFail();
        $class = SchoolClass::query()->firstOrFail();

        $this->get('/admissions/apply')->assertOk()->assertSee('Online admission application');

        $this->post('/admissions/apply', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'first_name' => 'Sara',
            'last_name' => 'Khan',
            'guardian_name' => 'Nadia Khan',
            'guardian_phone' => '03001112233',
            'guardian_relation' => 'mother',
            'admission_fee' => 1500,
        ])->assertRedirect();

        $application = AdmissionApplication::query()->where('first_name', 'Sara')->firstOrFail();
        $this->get('/admissions/track?application_no='.$application->application_no)
            ->assertOk()
            ->assertSee($application->application_no)
            ->assertSee('Sara Khan');
    }

    public function test_admin_can_approve_and_enroll_without_duplicate_student(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $session = AcademicSession::query()->firstOrFail();
        $class = SchoolClass::query()->firstOrFail();
        $section = Section::query()->firstOrFail();

        $this->actingAs($admin)->post('/admissions', [
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'first_name' => 'Hassan',
            'last_name' => 'Raza',
            'email' => 'hassan.raza@schoolerp.local',
            'guardian_name' => 'Ali Raza',
            'guardian_phone' => '03004445566',
            'guardian_relation' => 'father',
            'admission_fee' => 2000,
        ])->assertRedirect();

        $application = AdmissionApplication::query()->where('email', 'hassan.raza@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)->post('/admissions/'.$application->id.'/approve')->assertRedirect();
        $this->actingAs($admin)->post('/admissions/'.$application->id.'/enroll', [
            'section_id' => $section->id,
        ])->assertRedirect();

        $application->refresh();
        $this->assertSame('enrolled', $application->status);
        $this->assertNotNull($application->student_id);
        $this->assertSame(1, Student::query()->where('email', 'hassan.raza@schoolerp.local')->count());

        $this->actingAs($admin)->post('/admissions/'.$application->id.'/enroll', [
            'section_id' => $section->id,
        ])->assertRedirect();

        $this->assertSame(1, Student::query()->where('email', 'hassan.raza@schoolerp.local')->count());
    }

    public function test_student_cannot_manage_admissions(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();

        $this->actingAs($student)->get('/admissions')->assertForbidden();
        $this->actingAs($student)->get('/admissions/create')->assertForbidden();
    }
}
