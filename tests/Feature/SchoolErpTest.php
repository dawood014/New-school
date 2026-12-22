<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolErpTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_open_dashboard(): void
    {
        $this->withoutVite();
        $this->seed();

        $response = $this->post('/login', [
            'email' => 'admin@schoolerp.local',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Students');
        $this->get('/students')->assertOk()->assertSee('Ahmed Ali');
        $this->get('/fees')->assertOk();
        $this->get('/exams')->assertOk();
    }

    public function test_student_cannot_manage_users(): void
    {
        $this->withoutVite();
        $this->seed();

        $student = User::query()->where('email', 'student@schoolerp.local')->first();

        $this->actingAs($student)->get('/users')->assertForbidden();
        $this->actingAs($student)->get('/portal/profile')->assertRedirect(route('profile'));
        $this->actingAs($student)->get('/profile')->assertOk()->assertSee('My Profile');
    }
}
