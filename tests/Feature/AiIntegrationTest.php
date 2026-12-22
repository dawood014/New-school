<?php

namespace Tests\Feature;

use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_admin_can_use_software_assistant_knowledge_base(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();

        $this->actingAs($admin)->get('/ai/assistant')->assertOk()->assertSee('Software Assistant');

        $this->actingAs($admin)->post('/ai/assistant', [
            'question' => 'How can I register a new student?',
        ])->assertRedirect();

        $this->actingAs($admin)->get('/ai/assistant')
            ->assertOk()
            ->assertSee('Register student');
    }

    public function test_role_access_for_ai_modules(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->first();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->first();
        $accountant = User::query()->where('email', 'accountant@schoolerp.local')->first();

        $this->actingAs($student)->get('/ai/settings')->assertForbidden();
        $this->actingAs($student)->get('/ai/assistant')->assertForbidden();
        $this->actingAs($student)->get('/my-exams')->assertOk();

        $this->actingAs($teacher)->get('/ai/teacher')->assertOk();
        $this->actingAs($teacher)->get('/online-exams')->assertOk();
        $this->actingAs($teacher)->get('/ai/fees')->assertForbidden();

        $this->actingAs($accountant)->get('/ai/fees')->assertOk()->assertSee('Estimated monthly collection');
        $this->actingAs($accountant)->get('/ai/whatsapp')->assertForbidden();
    }

    public function test_student_can_attempt_and_submit_online_exam(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->first();
        $student = Student::query()->where('user_id', $studentUser->id)->first();
        $class = SchoolClass::query()->find($student->school_class_id);
        $subject = Subject::query()->where('code', 'MATH')->first();

        $this->actingAs($admin)->post('/online-exams', [
            'school_class_id' => $class->id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'title' => 'Algebra Quiz',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 30,
            'passing_marks' => 1,
            'type' => 'quiz',
        ])->assertRedirect();

        $exam = OnlineExam::query()->where('title', 'Algebra Quiz')->first();

        $this->actingAs($admin)->post('/online-exams/'.$exam->id.'/questions', [
            'type' => 'mcq',
            'question_text' => 'What is 2 + 2?',
            'marks' => 2,
            'options' => [
                'A' => ['text' => '3'],
                'B' => ['text' => '4'],
                'C' => ['text' => '5'],
                'D' => ['text' => '6'],
            ],
            'correct_option' => 'B',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/online-exams/'.$exam->id.'/publish')->assertRedirect();

        $this->actingAs($studentUser)->post('/my-exams/'.$exam->id.'/start')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$exam->id.'/take')->assertOk()->assertSee('What is 2 + 2?');

        $questionId = $exam->questions()->first()->id;
        $this->actingAs($studentUser)->postJson('/my-exams/'.$exam->id.'/answers', [
            'question_id' => $questionId,
            'selected_option' => 'B',
        ])->assertOk()->assertJson(['saved' => true]);

        $this->actingAs($studentUser)->post('/my-exams/'.$exam->id.'/submit')->assertRedirect();

        $attempt = OnlineExamAttempt::query()->where('online_exam_id', $exam->id)->where('student_id', $student->id)->first();
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(2, (float) $attempt->fresh()->result->obtained_marks);
    }

    public function test_existing_modules_still_open(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Help Assistant')
            ->assertSee('ai-assistant-widget')
            ->assertDontSee('AI Assistant');
        $this->actingAs($admin)->get('/students')->assertOk();
        $this->actingAs($admin)->get('/attendance')->assertOk();
        $this->actingAs($admin)->get('/fees')->assertOk();
        $this->actingAs($admin)->get('/exams')->assertOk();
        $this->actingAs($admin)->get('/ai/analytics')->assertOk();
        $this->actingAs($admin)->get('/ai/reports')->assertOk();
        $this->actingAs($admin)->get('/ai/settings')->assertOk()->assertSee('Advanced Settings')->assertDontSee('OpenAI');
        $this->actingAs($admin)->get('/ai/whatsapp')->assertOk()->assertSee('WhatsApp');
    }

    public function test_admin_can_chat_with_floating_assistant_widget(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();

        $this->actingAs($admin)->getJson('/ai/assistant/widget')
            ->assertOk()
            ->assertJson(['messages' => []]);

        $this->actingAs($admin)->postJson('/ai/assistant', [
            'question' => 'How can I register a new student?',
        ])->assertOk()->assertJsonPath('messages.1.role', 'assistant');
    }

    public function test_generated_report_preview_shows_structured_figures(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();

        $this->actingAs($admin)->post('/ai/reports', [
            'type' => 'management',
        ])->assertRedirect();

        $report = \App\Models\GeneratedReport::query()->latest('id')->first();

        $this->actingAs($admin)->get('/ai/reports/'.$report->id)
            ->assertOk()
            ->assertSee('Active students')
            ->assertSee('Fees collected')
            ->assertDontSee('"fee_collected"');
    }

    public function test_teacher_can_generate_drafts_without_openai(): void
    {
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->first();
        $class = SchoolClass::query()->first();
        $subject = Subject::query()->where('code', 'MATH')->first() ?? Subject::query()->first();

        $this->actingAs($teacher)->get('/ai/teacher')
            ->assertOk()
            ->assertDontSee('Lesson plans and AI question generation need OPENAI_API_KEY');

        $this->actingAs($teacher)->post('/ai/teacher/lesson-plans', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'topic' => 'Fractions',
            'duration_minutes' => 40,
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($teacher)->post('/ai/teacher/questions', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'topic' => 'Fractions',
            'type' => 'mcq',
            'difficulty' => 'medium',
            'count' => 2,
            'purpose' => 'quiz',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('lesson_plans', ['topic' => 'Fractions', 'status' => 'draft']);
        $this->assertDatabaseHas('question_banks', ['topic' => 'Fractions', 'status' => 'draft']);
    }
}
