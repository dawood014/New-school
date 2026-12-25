<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\OnlineExam;
use App\Models\QuestionBank;
use App\Models\QuestionBankOption;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExamWorkflowAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_student_and_parent_analytics_stay_on_authorized_records(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $parent = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();
        $own = $student->student;
        $other = Student::query()->where('id', '!=', $own->id)->first();

        $this->actingAs($student)
            ->get('/ai/analytics')
            ->assertOk()
            ->assertSee($own->fullName())
            ->assertSee('Subject-wise marks')
            ->assertSee('Recent attendance')
            ->assertDontSee('Students who need academic support');

        if ($other) {
            $this->actingAs($student)->get('/ai/analytics?student_id='.$other->id)->assertForbidden();
            $this->actingAs($student)->get('/ai/analytics')->assertDontSee($other->fullName());
        }

        $child = $parent->parentGuardian->students()->first();
        $this->actingAs($parent)
            ->get('/ai/analytics')
            ->assertOk()
            ->assertSee($child->fullName())
            ->assertDontSee('Students who need academic support');

        $unrelated = Student::query()->whereNotIn('id', $parent->parentGuardian->students()->pluck('id'))->first();
        if ($unrelated) {
            $this->actingAs($parent)->get('/ai/analytics?student_id='.$unrelated->id)->assertForbidden();
        }
    }

    public function test_super_admin_can_open_teacher_attendance_report_and_teacher_cannot(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $staff = Teacher::query()->where('status', 'active')->firstOrFail();

        StaffAttendance::query()->updateOrCreate(
            ['teacher_id' => $staff->id, 'attendance_date' => now()->toDateString()],
            ['status' => 'late', 'remarks' => 'Report check', 'marked_by' => $admin->id]
        );

        $this->actingAs($admin)
            ->get('/reports/teacher-attendance')
            ->assertOk()
            ->assertSee('Teacher Attendance Report')
            ->assertSee('Total Teachers')
            ->assertSee($staff->fullName())
            ->assertSee('Report check');

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Teacher Attendance Report');
        $this->actingAs($admin)->get('/reports/teacher-attendance/export')->assertOk();
        $this->actingAs($teacherUser)->get('/reports/teacher-attendance')->assertForbidden();
        $this->actingAs($teacherUser)->get('/portal/attendance')->assertOk()->assertSee('My Attendance');
    }

    public function test_teacher_is_limited_to_quizzes_and_cannot_approve_question_banks(): void
    {
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
        $class = SchoolClass::query()->where('name', 'Grade 5')->firstOrFail();
        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();

        $otherClass = SchoolClass::query()->create(['name' => 'Unassigned Class', 'numeric_order' => 99, 'status' => 'active']);
        $this->actingAs($teacher)->get('/online-exams')
            ->assertOk()
            ->assertSee('Create draft quiz')
            ->assertDontSee('Midterm')
            ->assertSee('Grade 5')
            ->assertDontSee('<option value="'.$otherClass->id.'">'.$otherClass->name.'</option>', false);
        $this->actingAs($teacher)->get('/ai/teacher')
            ->assertOk()
            ->assertSee('Grade 5')
            ->assertDontSee('<option value="'.$otherClass->id.'">'.$otherClass->name.'</option>', false);
        $this->actingAs($teacher)->post('/online-exams', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'title' => 'Official paper',
            'exam_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 30,
            'passing_marks' => 10,
            'type' => 'midterm',
        ])->assertForbidden();

        $this->actingAs($teacher)->post('/online-exams', [
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'title' => 'Class quiz',
            'exam_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 30,
            'passing_marks' => 10,
            'type' => 'quiz',
        ])->assertRedirect();

        $this->assertDatabaseHas('online_exams', ['title' => 'Class quiz', 'type' => 'quiz']);

        $question = QuestionBank::query()->create([
            'created_by' => $teacher->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'type' => 'mcq',
            'difficulty' => 'easy',
            'marks' => 1,
            'question_text' => 'Teacher workflow MCQ',
            'correct_answer' => 'B',
            'status' => 'draft',
            'source' => 'manual',
        ]);
        foreach (['A' => 'One', 'B' => 'Two', 'C' => 'Three', 'D' => 'Four'] as $label => $text) {
            QuestionBankOption::query()->create([
                'question_bank_id' => $question->id,
                'label' => $label,
                'option_text' => $text,
                'is_correct' => $label === 'B',
            ]);
        }

        $this->actingAs($teacher)->post('/ai/teacher/questions/'.$question->id.'/approve')->assertForbidden();
        $this->actingAs($teacher)->get('/question-bank/reviews')->assertForbidden();
        $this->actingAs($teacher)->post('/ai/teacher/questions/submit', ['question_ids' => [$question->id]])->assertRedirect();
        $this->assertSame('submitted', $question->fresh()->status);

        $this->actingAs($admin)->get('/question-bank/reviews')->assertOk()->assertSee('Teacher workflow MCQ')->assertSee('Two');
        $this->actingAs($admin)->post('/question-bank/'.$question->id.'/reject', ['remarks' => 'Needs a clearer stem'])->assertRedirect();
        $this->assertSame('rejected', $question->fresh()->status);
        $this->actingAs($teacher)->get('/ai/teacher')->assertOk()->assertSee('Needs a clearer stem');

        $this->actingAs($teacher)->post('/ai/teacher/questions/submit', ['question_ids' => [$question->id]])->assertRedirect();
        $this->actingAs($admin)->post('/question-bank/'.$question->id.'/approve')->assertRedirect();
        $this->assertSame('approved', $question->fresh()->status);

        $exam = OnlineExam::query()->where('title', 'Class quiz')->firstOrFail();
        $official = OnlineExam::query()->create([
            'created_by' => $admin->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'title' => 'Official midterm',
            'exam_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 60,
            'passing_marks' => 10,
            'total_marks' => 0,
            'type' => 'midterm',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->post('/online-exams/'.$official->id.'/import', ['question_ids' => [$question->id]])->assertRedirect();
        $this->actingAs($admin)->get('/online-exams/'.$official->id)->assertOk()->assertSee('Two')->assertSee('(correct)');
        $this->actingAs($teacher)->get('/online-exams/'.$official->id)->assertForbidden();
        $this->actingAs($teacher)->get('/online-exams/'.$exam->id)->assertOk();
    }

    public function test_question_bank_mcq_import_stores_and_displays_all_options(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
        $rows = [['class', 'subject', 'type', 'question_text', 'marks', 'correct_answer', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'difficulty', 'topic', 'explanation']];
        for ($i = 1; $i <= 10; $i++) {
            $rows[] = ['Grade 5', 'Mathematics', 'mcq', 'Imported MCQ number '.$i, '1', (string) ($i + 1), (string) $i, (string) ($i + 1), (string) ($i + 2), (string) ($i + 3), 'B', 'easy', 'Import', 'Option B is correct.'];
        }
        $rows[] = ['Grade 5', 'Mathematics', 'mcq', 'Broken MCQ without options', '1', '1', '', '', '', '', '', 'easy', 'Import', ''];

        $this->actingAs($admin)->post('/imports/question_bank', [
            'file' => $this->csvFile('question-bank-mcq.csv', $rows),
            'duplicate_strategy' => 'skip',
        ])->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(10, $batch->valid_rows);
        $this->assertSame(1, $batch->invalid_rows);

        $this->actingAs($admin)->post('/imports/'.$batch->id.'/confirm', [
            'duplicate_strategy' => 'skip',
            'confirm_token' => $batch->confirm_token,
        ])->assertRedirect();

        $this->actingAs($admin)->get('/imports/'.$batch->id)->assertOk()->assertSee('10 question(s) imported successfully');

        for ($i = 1; $i <= 10; $i++) {
            $question = QuestionBank::query()->where('question_text', 'Imported MCQ number '.$i)->firstOrFail();
            $this->assertSame(4, $question->options()->count());
            $this->assertSame('B', $question->options()->where('is_correct', true)->value('label'));
            $this->assertSame((string) ($i + 1), $question->options()->where('label', 'B')->value('option_text'));
        }

        $this->assertDatabaseMissing('question_banks', ['question_text' => 'Broken MCQ without options']);

        $this->actingAs($admin)
            ->get('/ai/teacher')
            ->assertOk()
            ->assertSee('Imported MCQ number 1')
            ->assertSee('A. 1')
            ->assertSee('B. 2')
            ->assertSee('C. 3')
            ->assertSee('D. 4');
    }

    public function test_unauthorized_roles_cannot_delete_students_or_parents(): void
    {
        $student = Student::query()->where('admission_no', 'ADM-2026-001')->firstOrFail();
        foreach (['principal', 'teacher', 'accountant', 'student', 'parent'] as $role) {
            $user = User::query()->where('email', $role.'@schoolerp.local')->firstOrFail();
            $this->actingAs($user)->delete('/students/'.$student->id)->assertForbidden();
        }
        $this->assertDatabaseHas('students', ['id' => $student->id, 'deleted_at' => null]);
    }

    private function csvFile(string $name, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        $handle = fopen($path, 'w');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        return new UploadedFile($path, $name, 'text/csv', null, true);
    }
}
