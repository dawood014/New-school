<?php

namespace Tests\Feature;

use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamResult;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlineExamLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_teacher_quizzes_are_private_and_lifecycle_is_authorized(): void
    {
        $teacherA = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $teacherB = $this->secondTeacher($teacherA);
        $controller = User::query()->where('email', 'exam@schoolerp.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $student = $studentUser->student;
        $class = SchoolClass::query()->findOrFail($student->school_class_id);
        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();

        $this->actingAs($teacherA)->post('/online-exams', [
            'school_class_id' => $class->id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'title' => 'Teacher A Private Quiz',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 30,
            'passing_marks' => 1,
            'type' => 'quiz',
            'randomize_questions' => 1,
            'randomize_options' => 1,
        ])->assertRedirect();

        $quiz = OnlineExam::query()->where('title', 'Teacher A Private Quiz')->firstOrFail();
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/questions', [
            'type' => 'mcq',
            'question_text' => 'Private quiz question one',
            'marks' => 1,
            'options' => ['A' => ['text' => 'Alpha'], 'B' => ['text' => 'Beta'], 'C' => ['text' => 'Gamma'], 'D' => ['text' => 'Delta']],
            'correct_option' => 'B',
        ])->assertRedirect();
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/questions', [
            'type' => 'mcq',
            'question_text' => 'Private quiz question two',
            'marks' => 1,
            'options' => ['A' => ['text' => 'One'], 'B' => ['text' => 'Two'], 'C' => ['text' => 'Three'], 'D' => ['text' => 'Four']],
            'correct_option' => 'A',
        ])->assertRedirect();

        $this->actingAs($teacherA)->get('/online-exams/'.$quiz->id)->assertOk()->assertSee('Announce quiz')->assertSee('Start quiz');
        $this->actingAs($teacherA)->get('/online-exams')->assertOk()->assertSee('Teacher A Private Quiz');
        $this->actingAs($teacherB)->get('/online-exams')->assertOk()->assertDontSee('Teacher A Private Quiz');
        $this->actingAs($teacherB)->get('/online-exams/'.$quiz->id)->assertForbidden();
        $this->actingAs($teacherB)->get('/online-exams/'.$quiz->id.'/monitor')->assertForbidden();
        $this->actingAs($teacherB)->post('/online-exams/'.$quiz->id.'/announce')->assertForbidden();
        $this->actingAs($teacherB)->post('/online-exams/'.$quiz->id.'/publish')->assertForbidden();

        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id)->assertNotFound();
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/announce')->assertRedirect();
        $this->assertSame('announced', $quiz->fresh()->status);
        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Teacher A Private Quiz');
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id)->assertOk()->assertSee('Questions will be available after it is started')->assertDontSee('Private quiz question one');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->assertDatabaseMissing('online_exam_attempts', ['online_exam_id' => $quiz->id, 'student_id' => $student->id]);

        $this->actingAs($teacherA)->get('/online-exams/'.$quiz->id)
            ->assertOk()
            ->assertSee('Start quiz')
            ->assertDontSee('Announce quiz');
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/publish')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id)->assertOk()->assertSee('I have read the examination instructions');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start')->assertSessionHasErrors('instructions_accepted');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();

        $take = $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id.'/take')
            ->assertOk()
            ->assertSee('Private quiz question one')
            ->assertSee('Private quiz question two')
            ->assertSee('Skip')
            ->assertSee('Finish examination')
            ->assertDontSee('(correct)');
        $firstOrder = $this->questionOrder($take->getContent());
        $refresh = $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id.'/take')->assertOk();
        $this->assertSame($firstOrder, $this->questionOrder($refresh->getContent()));

        $attempt = OnlineExamAttempt::query()->where('online_exam_id', $quiz->id)->where('student_id', $student->id)->firstOrFail();
        $this->assertNotEmpty($attempt->question_order);
        $this->assertNotEmpty($attempt->option_orders);

        $firstQuestion = $quiz->questions()->orderBy('id')->firstOrFail();
        $this->actingAs($studentUser)->postJson('/my-exams/'.$quiz->id.'/answers', [
            'question_id' => $firstQuestion->id,
            'skipped' => true,
        ])->assertOk();
        $this->assertTrue((bool) ($attempt->fresh()->skipped_flags[(string) $firstQuestion->id] ?? false));

        $this->actingAs($studentUser)->postJson('/my-exams/'.$quiz->id.'/answers', [
            'question_id' => $firstQuestion->id,
            'selected_option' => 'B',
        ])->assertOk();

        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/pause')->assertRedirect();
        $this->assertSame('paused', $quiz->fresh()->status);
        $this->actingAs($studentUser)->postJson('/my-exams/'.$quiz->id.'/answers', [
            'question_id' => $firstQuestion->id,
            'selected_option' => 'A',
        ])->assertStatus(423);
        $this->assertSame('B', $attempt->answers()->where('online_exam_question_id', $firstQuestion->id)->value('selected_option'));
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id.'/take')->assertOk()->assertSee('This examination is paused');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/submit')->assertRedirect();
        $this->assertSame('in_progress', $attempt->fresh()->status);

        $this->actingAs($teacherB)->post('/online-exams/'.$quiz->id.'/resume')->assertForbidden();
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/resume')->assertRedirect();
        $this->assertSame('published', $quiz->fresh()->status);
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id.'/take')->assertOk()->assertSee('checked', false);

        $this->actingAs($teacherA)->get('/online-exams/'.$quiz->id.'/monitor')
            ->assertOk()
            ->assertSee('Assigned')
            ->assertSee($student->fullName());

        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/stop')->assertRedirect();
        $this->assertSame('stopped', $quiz->fresh()->status);
        $this->assertSame('submitted', $attempt->fresh()->status);
        $this->assertNotNull($quiz->fresh()->stopped_at);
        $this->assertSame($teacherA->id, (int) $quiz->fresh()->stopped_by);
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->assertSame(1, OnlineExamAttempt::query()->where('online_exam_id', $quiz->id)->where('student_id', $student->id)->count());

        $this->actingAs($teacherB)->get('/online-exams/'.$quiz->id.'/reports')->assertForbidden();
        $this->actingAs($teacherA)->get('/online-exams/'.$quiz->id.'/reports')->assertOk();
        $this->actingAs($teacherA)->get('/online-exams/'.$quiz->id.'/attempts/'.$attempt->id)->assertOk();

        $result = OnlineExamResult::query()->where('online_exam_id', $quiz->id)->where('student_id', $student->id)->firstOrFail();
        $this->actingAs($teacherA)->post('/online-exams/'.$quiz->id.'/publish-results')->assertRedirect();
        $this->assertSame('published', $result->fresh()->status);
        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Teacher A Private Quiz');

        $official = OnlineExam::query()->create([
            'created_by' => $controller->id,
            'school_class_id' => $class->id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'title' => 'Controller Official Lifecycle',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 40,
            'passing_marks' => 1,
            'total_marks' => 0,
            'type' => 'final',
            'status' => 'draft',
        ]);
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/questions', [
            'type' => 'mcq',
            'question_text' => 'Official lifecycle question',
            'marks' => 2,
            'options' => ['A' => ['text' => 'A1'], 'B' => ['text' => 'B1'], 'C' => ['text' => 'C1'], 'D' => ['text' => 'D1']],
            'correct_option' => 'C',
        ])->assertRedirect();
        $this->actingAs($teacherA)->post('/online-exams/'.$official->id.'/pause')->assertForbidden();
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/schedule')->assertRedirect();
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/announce')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$official->id)->assertOk()->assertDontSee('Official lifecycle question');
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/publish')->assertRedirect();
        $this->actingAs($studentUser)->post('/my-exams/'.$official->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/pause')->assertRedirect();
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/resume')->assertRedirect();
        $this->actingAs($controller)->get('/online-exams/'.$official->id.'/monitor')->assertOk()->assertSee($student->fullName());
        $this->actingAs($admin)->get('/online-exams/'.$official->id)->assertOk();
        $this->actingAs($teacherA)->get('/online-exams/'.$official->id)->assertForbidden();
    }

    public function test_student_panel_shows_only_eligible_announced_and_started_exams(): void
    {
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $controller = User::query()->where('email', 'exam@schoolerp.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $student = $studentUser->student;
        $otherStudent = Student::query()->where('school_class_id', '!=', $student->school_class_id)->whereNotNull('user_id')->first();
        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();

        $quiz = OnlineExam::query()->create([
            'created_by' => $teacher->id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'academic_session_id' => $student->academic_session_id,
            'title' => 'Visible Grade Quiz',
            'exam_date' => now()->subDay()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 30,
            'passing_marks' => 1,
            'total_marks' => 1,
            'type' => 'quiz',
            'status' => 'draft',
        ]);
        $quiz->questions()->create([
            'type' => 'mcq',
            'question_text' => 'Visible quiz question',
            'marks' => 1,
            'sort_order' => 1,
        ]);

        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertDontSee('Visible Grade Quiz');
        $this->actingAs($teacher)->post('/online-exams/'.$quiz->id.'/announce')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Visible Grade Quiz');
        $this->actingAs($studentUser)->get('/dashboard')->assertOk()->assertSee('Visible Grade Quiz');
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id)->assertOk()->assertDontSee('Visible quiz question');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->assertDatabaseMissing('online_exam_attempts', ['online_exam_id' => $quiz->id, 'student_id' => $student->id]);

        $this->actingAs($teacher)->post('/online-exams/'.$quiz->id.'/publish')->assertRedirect();
        $this->assertTrue($quiz->fresh()->isOpenNow());
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id)->assertOk()->assertSee('I have read the examination instructions');
        $this->actingAs($studentUser)->post('/my-exams/'.$quiz->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$quiz->id.'/take')->assertOk()->assertSee('Visible quiz question');

        if ($otherStudent) {
            $this->actingAs($otherStudent->user)->get('/my-exams')->assertOk()->assertDontSee('Visible Grade Quiz');
            $this->actingAs($otherStudent->user)->get('/my-exams/'.$quiz->id)->assertForbidden();
        }

        $official = OnlineExam::query()->create([
            'created_by' => $controller->id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'academic_session_id' => $student->academic_session_id,
            'title' => 'Visible Official Exam',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 40,
            'passing_marks' => 1,
            'total_marks' => 1,
            'type' => 'final',
            'status' => 'draft',
        ]);
        $official->questions()->create([
            'type' => 'mcq',
            'question_text' => 'Visible official question',
            'marks' => 1,
            'sort_order' => 1,
        ]);
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/announce')->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('Visible Official Exam');
        $this->actingAs($studentUser)->get('/my-exams/'.$official->id)->assertOk()->assertDontSee('Visible official question');
        $this->actingAs($controller)->post('/online-exams/'.$official->id.'/publish')->assertRedirect();
        $this->actingAs($studentUser)->post('/my-exams/'.$official->id.'/start', ['instructions_accepted' => '1'])->assertRedirect();
        $this->actingAs($studentUser)->get('/my-exams/'.$official->id.'/take')->assertOk()->assertSee('Visible official question');
        $this->actingAs($teacher)->get('/online-exams/'.$official->id)->assertForbidden();
    }

    public function test_students_cannot_access_another_schools_examinations(): void
    {
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $student = $studentUser->student;
        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();

        $exam = OnlineExam::query()->create([
            'created_by' => $teacher->id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'subject_id' => $subject->id,
            'academic_session_id' => $student->academic_session_id,
            'title' => 'School One Visible Exam',
            'exam_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'duration_minutes' => 30,
            'passing_marks' => 1,
            'total_marks' => 1,
            'type' => 'quiz',
            'status' => 'published',
        ]);

        $otherSchool = School::query()->create([
            'name' => 'Other Academy',
            'slug' => 'other-academy-exams',
            'status' => 'active',
        ]);
        Subscription::query()->create([
            'school_id' => $otherSchool->id,
            'subscription_plan_id' => SubscriptionPlan::query()->value('id'),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
            'status' => 'active',
        ]);
        $foreignClass = SchoolClass::withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'name' => 'Other Grade',
            'numeric_order' => 1,
            'status' => 'active',
        ]);
        $foreignUser = User::query()->create([
            'role_id' => Role::query()->where('slug', 'student')->value('id'),
            'school_id' => $otherSchool->id,
            'name' => 'Foreign Student',
            'email' => 'foreign.student@schoolerp.local',
            'password' => 'password',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        Student::withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'user_id' => $foreignUser->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $foreignClass->id,
            'section_id' => $student->section_id,
            'admission_no' => 'ADM-FOREIGN-EXAM',
            'first_name' => 'Foreign',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->actingAs($studentUser)->get('/my-exams')->assertOk()->assertSee('School One Visible Exam');
        $this->actingAs($foreignUser)->get('/my-exams')->assertOk()->assertDontSee('School One Visible Exam');
        $this->actingAs($foreignUser)->get('/my-exams/'.$exam->id)->assertNotFound();
        $this->actingAs($foreignUser)->post('/my-exams/'.$exam->id.'/start', ['instructions_accepted' => '1'])->assertNotFound();
    }

    private function secondTeacher(User $teacherA): User
    {
        $role = Role::query()->where('slug', 'teacher')->firstOrFail();
        $user = User::query()->create([
            'role_id' => $role->id,
            'school_id' => $teacherA->school_id,
            'name' => 'Second Teacher',
            'email' => 'teacher.b@schoolerp.local',
            'password' => 'password',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $teacher = Teacher::query()->create([
            'school_id' => $teacherA->school_id,
            'user_id' => $user->id,
            'employee_id' => 'T-PRIVACY',
            'first_name' => 'Second',
            'last_name' => 'Teacher',
            'email' => 'teacher.b@schoolerp.local',
            'status' => 'active',
        ]);
        $classSection = $teacherA->teacher->classSections()->first();
        if ($classSection) {
            \App\Models\ClassSection::query()
                ->where('school_class_id', $classSection->school_class_id)
                ->where('section_id', '!=', $classSection->section_id)
                ->update(['class_teacher_id' => $teacher->id]);
        }

        return $user->fresh('teacher');
    }

    private function questionOrder(string $html): array
    {
        preg_match_all('/Private quiz question (one|two)/', $html, $matches);

        return $matches[0];
    }
}
