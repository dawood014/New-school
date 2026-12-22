<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationBackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_dashboard_does_not_show_back_button(): void
    {
        $this->actingAs($this->admin())
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('data-erp-back', false);
    }

    public function test_student_pages_show_back_button_and_breadcrumbs(): void
    {
        $student = $this->student();

        $this->actingAs($this->admin())
            ->get('/students')
            ->assertOk()
            ->assertSee('data-erp-back', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Students');

        $this->actingAs($this->admin())
            ->get('/students/create')
            ->assertOk()
            ->assertSee('data-erp-back', false)
            ->assertSee('Add Student');

        $this->actingAs($this->admin())
            ->get('/students/'.$student->id)
            ->assertOk()
            ->assertSee('data-erp-back', false)
            ->assertSee($student->fullName());
    }

    public function test_back_from_student_details_returns_to_filtered_list(): void
    {
        $student = $this->student();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/students?search=Ahmed')->assertOk();

        $this->actingAs($admin)
            ->get('/students/'.$student->id)
            ->assertOk()
            ->assertSee('href="/students?search=Ahmed"', false);
    }

    public function test_back_from_edit_student_returns_to_student_list_when_opened_from_list(): void
    {
        $student = $this->student();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/students')->assertOk();

        $this->actingAs($admin)
            ->get('/students/'.$student->id.'/edit')
            ->assertOk()
            ->assertSee('href="/students"', false)
            ->assertSee('Edit Student');
    }

    public function test_back_from_edit_teacher_returns_to_teacher_details(): void
    {
        $teacher = Teacher::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/teachers')->assertOk();
        $this->actingAs($admin)->get('/teachers/'.$teacher->id)->assertOk();

        $this->actingAs($admin)
            ->get('/teachers/'.$teacher->id.'/edit')
            ->assertOk()
            ->assertSee('href="/teachers/'.$teacher->id.'"', false);
    }

    public function test_direct_edit_student_falls_back_to_student_details(): void
    {
        $student = $this->student();

        $this->actingAs($this->admin())
            ->get('/students/'.$student->id.'/edit')
            ->assertOk()
            ->assertSee('href="/students/'.$student->id.'"', false);
    }

    public function test_direct_student_list_falls_back_to_dashboard(): void
    {
        $this->actingAs($this->admin())
            ->get('/students')
            ->assertOk()
            ->assertSee('href="/dashboard"', false);
    }

    public function test_major_modules_render_back_button(): void
    {
        $admin = $this->admin();
        $pages = [
            '/teachers',
            '/parents',
            '/classes',
            '/sections',
            '/subjects',
            '/sessions',
            '/attendance',
            '/exams',
            '/fees',
            '/timetable',
            '/homework',
            '/notices',
            '/reports',
            '/users',
            '/ai/analytics',
            '/ai/reports',
            '/ai/fees',
            '/ai/teacher',
            '/online-exams',
            '/ai/settings',
            '/imports/history',
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)
                ->get($page)
                ->assertOk()
                ->assertSee('data-erp-back', false)
                ->assertSee('>Back<', false);
        }
    }

    public function test_create_form_keeps_old_input_after_validation_error(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/students/create')->assertOk();

        $this->actingAs($admin)
            ->from('/students/create')
            ->post('/students', [
                'first_name' => 'KeepMe',
                'last_name' => '',
            ])
            ->assertRedirect('/students/create');

        $this->actingAs($admin)
            ->get('/students/create')
            ->assertOk()
            ->assertSee('KeepMe')
            ->assertSee('data-erp-back', false);
    }

    private function admin(): User
    {
        return User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
    }

    private function student(): Student
    {
        return Student::query()->where('first_name', 'Ahmed')->where('last_name', 'Ali')->firstOrFail();
    }
}
