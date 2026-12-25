<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportAndActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_student_listing_shows_action_menu_with_delete_for_admin(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->first();

        $student = Student::query()->where('admission_no', 'ADM-2026-001')->firstOrFail();

        $this->actingAs($admin)
            ->get('/students')
            ->assertOk()
            ->assertSee('Actions')
            ->assertSee('View Academic History')
            ->assertSee('Archive')
            ->assertSee('Delete '.$student->fullName(), false);

        $this->actingAs($teacher)
            ->get('/students')
            ->assertOk()
            ->assertDontSee('Delete '.$student->fullName(), false);
    }

    public function test_authorized_admin_can_soft_delete_student_and_parent_without_removing_history(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $teacher = User::query()->where('email', 'teacher@schoolerp.local')->first();
        $student = Student::query()->where('admission_no', 'ADM-2026-001')->first();
        $parent = ParentGuardian::query()->first();
        $linkedStudentId = Student::query()->where('admission_no', 'ADM-2026-002')->value('id');

        $this->actingAs($teacher)->delete('/students/'.$student->id)->assertForbidden();
        $this->actingAs($teacher)->delete('/parents/'.$parent->id)->assertForbidden();

        $this->actingAs($admin)->delete('/students/'.$student->id)->assertRedirect(route('students.index'));
        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $this->assertDatabaseHas('student_histories', ['student_id' => $student->id, 'action' => 'deleted']);

        $this->actingAs($admin)->delete('/parents/'.$parent->id)->assertRedirect(route('parents.index'));
        $this->assertSoftDeleted('parent_guardians', ['id' => $parent->id]);
        if ($linkedStudentId) {
            $this->assertDatabaseHas('students', ['id' => $linkedStudentId, 'deleted_at' => null]);
            $this->assertDatabaseHas('students', ['id' => $linkedStudentId, 'parent_guardian_id' => null]);
        }
    }

    public function test_student_can_be_archived_with_history(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $student = Student::query()->where('admission_no', 'ADM-2026-001')->first();

        $this->actingAs($admin)
            ->post('/students/'.$student->id.'/archive', ['notes' => 'Left the school'])
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'withdrawn']);
        $this->assertDatabaseHas('student_histories', ['student_id' => $student->id, 'action' => 'archived']);
    }

    public function test_student_role_cannot_open_import_or_bulk_delete_students(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->first();
        $record = Student::query()->first();

        $this->actingAs($student)->get('/imports/students/create')->assertForbidden();
        $this->actingAs($student)->post('/bulk/students', [
            'action' => 'delete',
            'ids' => [$record->id],
        ])->assertForbidden();
    }

    public function test_admin_can_download_student_templates(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();

        $this->actingAs($admin)->get('/imports/students/template/csv')->assertOk();
        $this->actingAs($admin)->get('/imports/students/template/xlsx')->assertOk();
    }

    public function test_valid_student_csv_can_be_previewed_and_imported(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $file = $this->csvFile('students.csv', [
            ['admission_no', 'first_name', 'last_name', 'student_name', 'gender', 'date_of_birth', 'class', 'section', 'phone', 'email', 'address', 'parent_phone', 'roll_no', 'status'],
            ['IMP-100', 'Ali', 'Khan', 'Ali Khan', 'male', '2012-05-10', 'Grade 5', 'A', '03001234567', 'ali.import@example.com', 'Peshawar', '', '11', 'active'],
        ]);

        $preview = $this->actingAs($admin)->post('/imports/students', [
            'file' => $file,
            'duplicate_strategy' => 'skip',
        ]);

        $batch = ImportBatch::query()->latest('id')->first();
        $preview->assertRedirect(route('imports.preview', $batch));
        $this->assertSame(1, $batch->valid_rows);

        $this->actingAs($admin)->post('/imports/'.$batch->id.'/confirm', [
            'duplicate_strategy' => 'skip',
            'confirm_token' => $batch->confirm_token,
        ])->assertRedirect(route('imports.show', $batch));

        $this->assertDatabaseHas('students', ['admission_no' => 'IMP-100', 'first_name' => 'Ali']);
        $this->actingAs($admin)->get('/imports/history')->assertOk()->assertSee('students.csv');
    }

    public function test_import_rejects_missing_class_and_duplicate_admission_numbers(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $file = $this->csvFile('invalid-students.csv', [
            ['admission_no', 'first_name', 'last_name', 'class', 'section', 'date_of_birth'],
            ['ADM-2026-001', 'Ahmed', 'Ali', 'Grade 5', 'A', '2015-03-12'],
            ['IMP-404', 'Noor', 'Khan', 'Missing Class', 'A', '2014-01-01'],
            ['', 'Empty', 'Admission', 'Grade 5', 'A', '2014-01-01'],
        ]);

        $this->actingAs($admin)->post('/imports/students', [
            'file' => $file,
            'duplicate_strategy' => 'skip',
        ])->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->first();
        $this->assertSame(1, $batch->duplicate_rows);
        $this->assertSame(2, $batch->invalid_rows);

        $this->actingAs($admin)
            ->get('/imports/'.$batch->id.'/preview')
            ->assertOk()
            ->assertSee('Class not found')
            ->assertSee('Duplicate record');

        $this->actingAs($admin)->get('/imports/'.$batch->id.'/errors')->assertOk();
        $this->assertSame(0, Student::query()->where('admission_no', 'IMP-404')->count());
        $this->assertTrue(SchoolClass::query()->where('name', 'Missing Class')->doesntExist());
    }

    public function test_stop_strategy_blocks_import_when_duplicates_exist(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $file = $this->csvFile('dup-students.csv', [
            ['admission_no', 'first_name', 'last_name', 'class', 'section'],
            ['ADM-2026-001', 'Ahmed', 'Ali', 'Grade 5', 'A'],
        ]);

        $this->actingAs($admin)->post('/imports/students', [
            'file' => $file,
            'duplicate_strategy' => 'stop',
        ]);

        $batch = ImportBatch::query()->latest('id')->first();
        $this->actingAs($admin)->post('/imports/'.$batch->id.'/confirm', [
            'duplicate_strategy' => 'stop',
            'confirm_token' => $batch->confirm_token,
        ])->assertRedirect(route('imports.preview', $batch));

        $this->assertSame('preview', $batch->fresh()->status);
    }

    public function test_repeated_import_skips_existing_student(): void
    {
        $admin = User::query()->where('email', 'admin@schoolerp.local')->first();
        $rows = [
            ['admission_no', 'first_name', 'last_name', 'class', 'section'],
            ['IMP-200', 'Hina', 'Shah', 'Grade 5', 'A'],
        ];

        $this->actingAs($admin)->post('/imports/students', [
            'file' => $this->csvFile('first.csv', $rows),
            'duplicate_strategy' => 'skip',
        ]);
        $first = ImportBatch::query()->latest('id')->first();
        $this->actingAs($admin)->post('/imports/'.$first->id.'/confirm', [
            'duplicate_strategy' => 'skip',
            'confirm_token' => $first->confirm_token,
        ]);

        $this->actingAs($admin)->post('/imports/students', [
            'file' => $this->csvFile('second.csv', $rows),
            'duplicate_strategy' => 'skip',
        ]);
        $second = ImportBatch::query()->latest('id')->first();
        $this->assertSame(1, $second->duplicate_rows);

        $this->actingAs($admin)->post('/imports/'.$second->id.'/confirm', [
            'duplicate_strategy' => 'skip',
            'confirm_token' => $second->confirm_token,
        ]);

        $this->assertSame(1, Student::query()->where('admission_no', 'IMP-200')->count());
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
