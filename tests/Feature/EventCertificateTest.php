<?php

namespace Tests\Feature;

use App\Models\IssuedCertificate;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_conflicting_events_are_blocked_and_certificate_uses_real_student(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();

        $payload = [
            'title' => 'Sports Day',
            'type' => 'sports',
            'starts_at' => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
            'location' => 'Main Ground',
        ];

        $this->actingAs($admin)->post('/events', $payload)->assertRedirect();
        $this->actingAs($admin)->post('/events', array_merge($payload, ['title' => 'Another match']))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(1, SchoolEvent::query()->count());

        $this->actingAs($admin)->post('/certificates/issue', [
            'type' => 'bonafide',
            'student_id' => $student->id,
            'title' => 'Bonafide Certificate',
        ])->assertRedirect();

        $certificate = IssuedCertificate::query()->firstOrFail();
        $this->assertSame($student->id, $certificate->student_id);
        $this->assertStringContainsString($student->fullName(), $certificate->body);

        $this->actingAs($admin)->get('/certificates/'.$certificate->id.'/pdf')->assertOk();
    }
}
