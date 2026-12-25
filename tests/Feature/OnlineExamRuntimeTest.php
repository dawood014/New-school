<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamEvent;
use App\Models\OnlineExamRestriction;
use App\Models\OnlineExamResult;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnlineExamRuntimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_question_approval_exam_runtime_and_published_results(): void
    {
        $controller = User::query()->where('email', 'exam@schoolerp.local')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $parent = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();
        $student = $studentUser->student;
        $class = SchoolClass::query()->findOrFail($student->school_class_id);
        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();
        $otherStudent = Student::query()->where('school_class_id', '!=', $student->school_class_id)->whereNotNull('user_id')->first();

        $this->actingAs($teacher)->post('/ai/teacher/questions/manual', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'type' => 'mcq',
            'difficulty' => 'easy',
            'marks' => 2,
            'question_text' => 'Runtime approval MCQ',
            'option_a' => 'One',
            'option_b' => 'Two',
            'option_c' => 'Three',
            'option_d' => 'Four',
            'correct_option' => 'B',
        ])->assertRedirect();

        $question = QuestionBank::query()->where('question_text', 'Runtime approval MCQ')->firstOrFail();
        $this->actingAs($teacher)->post('/ai/teacher/questions/submit', ['question_ids' => [$question->id]])->assertRedirect();
        $this->actingAs($teacher)->post('/question-bank/'.$question->id.'/approve')->assertForbidden();

        $this->actingAs($controller)->get('/question-bank/reviews')->assertOk()->assertSee('Runtime approval MCQ');
        $this->actingAs($controller)->post('/question-bank/'.$question->id.'/reject', ['remarks' => 'Clarify the stem'])->assertRedirect();
        $this->assertSame('rejected', $question->fresh()->status);
        $this->actingAs($teacher)->post('/ai/teacher/questions/submit', ['question_ids' => [$question->id]])->assertRedirect();
        $this->actingAs($controller)->post('/question-bank/bulk', [
            'question_ids' => [$question->id],
            'action' => 'approve',
        ])->assertRedirect();
        $this->assertSame('approved', $question->fresh()->status);

        $this->actingAs($controller)->post('/online-exams', [
            'school_class_id' => $class->id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'academic_session_id' => $student->academic_session_id,
            'title' => 'Runtime Official Exam',
            'description' => 'Official runtime paper',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 30,
            'passing_marks' => 1,
            'allowed_attempts' => 1,
            'type' => 'final',
            'randomize_questions' => 1,
            'randomize_options' => 1,
        ])->assertRedirect();

        $exam = OnlineExam::query()->where('title', 'Runtime Official Exam')->firstOrFail();
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/import', ['question_ids' => [$question->id]])->assertRedirect();
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/schedule')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$exam->id)->assertNotFound();
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/publish')->assertRedirect();

        if ($otherStudent) {
            $this->actingAs($otherStudent->user)->get('/my-exams/'.$exam->id)->assertForbidden();
            $this->actingAs($otherStudent->user)->post('/my-exams/'.$exam->id.'/start')->assertForbidden();
        }

        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Runtime Official Exam');
        $this->actingAs($studentUser)->post('/my-exams/'.$exam->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$exam->id.'/take')
            ->assertOk()
            ->assertSee('Runtime approval MCQ')
            ->assertDontSee('(correct)');

        $examQuestion = $exam->questions()->firstOrFail();
        $this->actingAs($studentUser)->postJson('/my-exams/'.$exam->id.'/answers', [
            'question_id' => $examQuestion->id,
            'selected_option' => 'B',
        ])->assertOk()->assertJson(['saved' => true]);

        $this->actingAs($studentUser)->get('/my-exams/'.$exam->id.'/take')->assertOk()->assertSee('checked', false);

        $attempt = OnlineExamAttempt::query()->where('online_exam_id', $exam->id)->where('student_id', $student->id)->firstOrFail();
        $this->actingAs($studentUser)->postJson('/my-exams/'.$exam->id.'/events', ['event_type' => 'tab_hidden'])->assertOk();
        $this->assertDatabaseHas('online_exam_events', [
            'online_exam_attempt_id' => $attempt->id,
            'event_type' => 'tab_hidden',
        ]);

        $this->actingAs($teacher)->get('/online-exams/'.$exam->id.'/monitor')->assertForbidden();
        $this->actingAs($controller)->get('/online-exams/'.$exam->id.'/monitor')->assertOk()->assertSee($student->fullName());
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/attempts/'.$attempt->id.'/restrict', [
            'reason' => 'Repeated focus loss',
        ])->assertRedirect();

        $this->assertTrue($attempt->fresh()->isRestricted());
        $this->actingAs($studentUser)->postJson('/my-exams/'.$exam->id.'/answers', [
            'question_id' => $examQuestion->id,
            'selected_option' => 'A',
        ])->assertStatus(423);
        $this->assertSame('B', $attempt->answers()->first()->selected_option);

        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/attempts/'.$attempt->id.'/release')->assertRedirect();
        $this->assertFalse($attempt->fresh()->isRestricted());
        $this->assertDatabaseHas('online_exam_restrictions', [
            'online_exam_attempt_id' => $attempt->id,
            'release_type' => 'early',
        ]);

        $this->actingAs($studentUser)->post('/my-exams/'.$exam->id.'/submit')->assertRedirect();
        $this->actingAs($studentUser)->post('/my-exams/'.$exam->id.'/submit')->assertRedirect();
        $this->assertSame(1, OnlineExamAttempt::query()->where('online_exam_id', $exam->id)->where('student_id', $student->id)->count());

        $result = OnlineExamResult::query()->where('online_exam_id', $exam->id)->where('student_id', $student->id)->firstOrFail();
        $this->assertEquals(2, (float) $result->obtained_marks);
        $this->actingAs($studentUser)->get('/my-exams')->assertDontSee('Pass');
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/publish-results')->assertRedirect();
        $this->assertSame('preliminary', $result->fresh()->status);

        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/approve-results')->assertRedirect();
        $this->actingAs($controller)->post('/online-exams/'.$exam->id.'/publish-results')->assertRedirect();
        $this->assertSame('published', $result->fresh()->status);

        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Pass');
        $this->actingAs($parent)->get('/portal/results')->assertOk()->assertSee('Runtime Official Exam')->assertSee('Pass');
        $this->actingAs($parent)->get('/portal/results/online/'.$result->id.'/pdf')->assertOk();

        $unlinked = Student::query()->whereDoesntHave('parentGuardian', fn ($query) => $query->whereKey($parent->parentGuardian->id))->where('id', '!=', $student->id)->first();
        if ($unlinked) {
            $foreign = OnlineExamResult::query()->create([
                'online_exam_attempt_id' => $attempt->id,
                'online_exam_id' => $exam->id,
                'student_id' => $unlinked->id,
                'obtained_marks' => 1,
                'total_marks' => 2,
                'percentage' => 50,
                'status' => 'published',
            ]);
            $this->actingAs($parent)->get('/portal/results/online/'.$foreign->id.'/pdf')->assertForbidden();
        }
    }

    public function test_school_admin_password_reset_is_scoped_and_hashed(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $student = Student::query()->where('school_id', $admin->school_id)->whereNotNull('user_id')->firstOrFail();
        $oldHash = $student->user->password;

        $this->actingAs($admin)->get('/students')->assertOk()->assertSee('Reset Password');
        $this->actingAs($teacher)->post('/students/'.$student->id.'/reset-password')->assertForbidden();

        $this->actingAs($admin)->post('/students/'.$student->id.'/reset-password', [
            'mode' => 'manual',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/students/'.$student->id.'/reset-password', [
            'mode' => 'manual',
            'password' => 'Newpass12',
            'password_confirmation' => 'Mismatch12',
        ])->assertSessionHasErrors('password');

        $response = $this->actingAs($admin)->post('/students/'.$student->id.'/reset-password', [
            'mode' => 'manual',
            'password' => 'Newpass12',
            'password_confirmation' => 'Newpass12',
        ]);
        $response->assertRedirect()->assertSessionHas('success')->assertSessionMissing('generated_password');
        $this->assertTrue(Hash::check('Newpass12', $student->user()->first()->password));
        $this->assertNotSame($oldHash, $student->user()->first()->password);

        $generated = $this->actingAs($admin)->post('/students/'.$student->id.'/reset-password');
        $generated->assertRedirect()->assertSessionHas('generated_password');
        $plain = session('generated_password');
        $this->assertTrue(Hash::check($plain, $student->user()->first()->password));
        $this->assertFalse(ActivityLog::query()->where('action', 'student.password_reset')->where('description', 'like', '%'.$plain.'%')->exists());

        $other = Student::query()->where('school_id', '!=', $admin->school_id)->whereNotNull('user_id')->first();
        if ($other) {
            $this->actingAs($admin)->post('/students/'.$other->id.'/reset-password')->assertNotFound();
        }
    }
}
