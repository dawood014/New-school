<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_dashboard_uses_grouped_navigation_without_ai_labels(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('People Management')
            ->assertSee('Academic Management')
            ->assertSee('Student Analytics')
            ->assertSee('Report Generation')
            ->assertSee('Fee Intelligence')
            ->assertSee('WhatsApp Assistant')
            ->assertSee('Teacher Assistant')
            ->assertSee('Advanced Settings')
            ->assertSee('Total Parents')
            ->assertSee('Upcoming Examinations')
            ->assertDontSee('AI Student Analytics')
            ->assertDontSee('AI Report Generator')
            ->assertDontSee('AI Settings')
            ->assertDontSee('AI Assistant');
    }

    public function test_admin_can_open_and_update_general_settings(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)->get('/settings/general')->assertOk()->assertSee('General Settings');
        $this->actingAs($admin)->get('/settings/system')->assertOk()->assertSee('System Settings');

        $this->actingAs($admin)->put('/settings/general', [
            'school_name' => 'School ERP Academy',
            'email' => 'office@schoolerp.local',
            'phone' => '03000000000',
            'address' => 'Campus Road',
        ])->assertRedirect();
    }

    public function test_student_cannot_open_settings_or_user_management(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();

        $this->actingAs($student)->get('/settings/general')->assertForbidden();
        $this->actingAs($student)->get('/users')->assertForbidden();
        $this->actingAs($student)->get('/fees')->assertRedirect('/portal/fees');
        $this->actingAs($student)->get('/exams')->assertRedirect('/portal/results');
        $this->actingAs($student)->get('/attendance')->assertRedirect('/portal/attendance');
        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Users & Roles')
            ->assertDontSee('Total Students')
            ->assertSee('My Portal')
            ->assertSee('Fee Records');
    }

    public function test_listing_search_pages_open(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)->get('/teachers?search=Ayesha')->assertOk()->assertSee('Ayesha');
        $this->actingAs($admin)->get('/subjects?search=Math')->assertOk()->assertSee('Mathematics');
        $this->actingAs($admin)->get('/users?search=admin')->assertOk()->assertSee('admin@schoolerp.local');
        $this->actingAs($admin)->get('/classes?search=Grade')->assertOk()->assertSee('Grade 5');
    }
}
