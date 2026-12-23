<?php

namespace Tests\Feature;

use App\Models\CommunicationThread;
use App\Models\DisciplineIncident;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationDisciplineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_parent_can_message_only_about_own_child(): void
    {
        $parent = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();
        $ownChild = $parent->parentGuardian->students()->firstOrFail();
        $other = Student::query()->withoutGlobalScopes()->create([
            'school_id' => $ownChild->school_id,
            'academic_session_id' => $ownChild->academic_session_id,
            'school_class_id' => $ownChild->school_class_id,
            'section_id' => $ownChild->section_id,
            'admission_no' => 'ADM-OTHER-1',
            'first_name' => 'Other',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->actingAs($parent)->post('/communication/threads', [
            'student_id' => $ownChild->id,
            'subject' => 'Homework support',
            'body' => 'Please share this week plan.',
        ])->assertRedirect();

        $this->assertSame(1, CommunicationThread::query()->count());

        $this->actingAs($parent)->post('/communication/threads', [
            'student_id' => $other->id,
            'subject' => 'Not allowed',
            'body' => 'Should fail',
        ])->assertForbidden();
    }

    public function test_admin_can_record_discipline_incident(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->post('/discipline/incidents', [
            'student_id' => $student->id,
            'incident_date' => now()->toDateString(),
            'title' => 'Late arrival',
            'description' => 'Student arrived after assembly.',
            'action_taken' => 'Verbal warning',
            'parent_notified' => 1,
        ])->assertRedirect();

        $this->assertSame(1, DisciplineIncident::query()->count());
    }
}
