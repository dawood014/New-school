<?php

namespace Tests\Feature;

use App\Models\ParentGuardian;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_guest_is_redirected_from_profile(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->put('/profile', ['name' => 'Nope'])->assertRedirect('/login');
    }

    public function test_every_panel_user_can_open_own_profile(): void
    {
        foreach ($this->panelEmails() as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertSee('My Profile')
                ->assertSee(route('profile'), false);

            $this->actingAs($user)
                ->get('/profile')
                ->assertOk()
                ->assertSee('My Profile')
                ->assertSee('Save Changes')
                ->assertSee('Cancel')
                ->assertSee($user->name)
                ->assertSee($user->email)
                ->assertDontSee('Username');
        }
    }

    public function test_student_profile_updates_user_and_student_record(): void
    {
        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $other = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();
        $student = Student::query()->where('user_id', $studentUser->id)->firstOrFail();
        $originalAdmission = $student->admission_no;
        $originalClass = $student->school_class_id;

        $this->actingAs($studentUser)
            ->put('/profile', [
                'name' => 'Ahmed Raza',
                'email' => 'ahmed.updated@schoolerp.local',
                'phone' => '03009998877',
                'gender' => 'male',
                'date_of_birth' => '2015-03-12',
                'blood_group' => 'B+',
                'religion' => 'Islam',
                'address' => 'Updated student address',
                'admission_no' => 'HACKED',
                'school_class_id' => 999,
                'role_id' => $other->role_id,
                'status' => 'inactive',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success', 'Profile updated successfully.');

        $studentUser->refresh();
        $student->refresh();
        $other->refresh();

        $this->assertSame('Ahmed Raza', $studentUser->name);
        $this->assertSame('ahmed.updated@schoolerp.local', $studentUser->email);
        $this->assertSame('03009998877', $studentUser->phone);
        $this->assertSame('active', $studentUser->status);
        $this->assertSame('student', $studentUser->role->slug);
        $this->assertSame('Ahmed', $student->first_name);
        $this->assertSame('Raza', $student->last_name);
        $this->assertSame('ahmed.updated@schoolerp.local', $student->email);
        $this->assertSame('03009998877', $student->phone);
        $this->assertSame('B+', $student->blood_group);
        $this->assertSame('Updated student address', $student->address);
        $this->assertSame($originalAdmission, $student->admission_no);
        $this->assertSame($originalClass, $student->school_class_id);
        $this->assertSame('Imran Ali', $other->name);

        $this->actingAs($studentUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ahmed Raza')
            ->assertSee('ahmed.updated@schoolerp.local');
    }

    public function test_teacher_and_parent_profile_updates_sync_linked_records(): void
    {
        $teacherUser = User::query()->where('email', 'teacher@schoolerp.local')->firstOrFail();
        $parentUser = User::query()->where('email', 'parent@schoolerp.local')->firstOrFail();

        $this->actingAs($teacherUser)
            ->put('/profile', [
                'name' => 'Ayesha Noor',
                'email' => 'teacher@schoolerp.local',
                'phone' => '03001110000',
                'gender' => 'female',
                'qualification' => 'M.Phil',
                'specialization' => 'Algebra',
                'address' => 'Teacher street',
            ])
            ->assertRedirect(route('profile'));

        $teacher = Teacher::query()->where('user_id', $teacherUser->id)->firstOrFail();
        $this->assertSame('Ayesha Noor', $teacherUser->fresh()->name);
        $this->assertSame('Ayesha', $teacher->first_name);
        $this->assertSame('Noor', $teacher->last_name);
        $this->assertSame('M.Phil', $teacher->qualification);
        $this->assertSame('Algebra', $teacher->specialization);
        $this->assertSame('T-1001', $teacher->employee_id);

        $this->actingAs($parentUser)
            ->put('/profile', [
                'name' => 'Imran Raza',
                'email' => 'parent@schoolerp.local',
                'phone' => '03001230000',
                'occupation' => 'Architect',
                'relation' => 'father',
                'address' => 'New parent address',
            ])
            ->assertRedirect(route('profile'));

        $parent = ParentGuardian::query()->where('user_id', $parentUser->id)->firstOrFail();
        $this->assertSame('Imran Raza', $parentUser->fresh()->name);
        $this->assertSame('Imran', $parent->first_name);
        $this->assertSame('Raza', $parent->last_name);
        $this->assertSame('Architect', $parent->occupation);
        $this->assertSame('New parent address', $parent->address);
    }

    public function test_staff_can_update_profile_and_photo(): void
    {
        Storage::fake('public');
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();

        $this->actingAs($admin)
            ->put('/profile', [
                'name' => 'Office Administrator',
                'email' => 'office@schoolerp.local',
                'phone' => '03000001111',
                'photo' => UploadedFile::fake()->image('office.png', 120, 120),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Office Administrator', $admin->name);
        $this->assertSame('03000001111', $admin->phone);
        $this->assertNotNull($admin->photo_path);
        Storage::disk('public')->assertExists($admin->photo_path);
    }

    public function test_profile_validation_and_password_change(): void
    {
        $principal = User::query()->where('email', 'principal@schoolerp.local')->firstOrFail();

        $this->actingAs($principal)
            ->from('/profile')
            ->put('/profile', [
                'name' => '',
                'email' => 'not-an-email',
                'phone' => str_repeat('1', 40),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['name', 'email', 'phone']);

        $this->actingAs($principal)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'School Principal',
                'email' => 'principal@schoolerp.local',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['current_password', 'password']);

        $this->actingAs($principal)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'School Principal',
                'email' => 'principal@schoolerp.local',
                'current_password' => 'wrong-password',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['current_password']);

        $this->actingAs($principal)
            ->put('/profile', [
                'name' => 'School Principal',
                'email' => 'principal@schoolerp.local',
                'current_password' => 'password',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $principal->refresh();
        $this->assertTrue(Hash::check('new-secret', $principal->password));
        $this->assertFalse(Hash::check('password', $principal->password));

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'principal@schoolerp.local',
            'password' => 'new-secret',
        ])->assertRedirect('/dashboard');
    }

    public function test_user_cannot_take_another_accounts_email(): void
    {
        $accountant = User::query()->where('email', 'accountant@schoolerp.local')->firstOrFail();

        $this->actingAs($accountant)
            ->from('/profile')
            ->put('/profile', [
                'name' => 'School Accountant',
                'email' => 'admin@schoolerp.local',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['email']);

        $this->assertSame('accountant@schoolerp.local', $accountant->fresh()->email);
        $this->assertSame('School Super Admin', User::query()->where('email', 'admin@schoolerp.local')->value('name'));
    }

    public function test_legacy_portal_profile_redirects_to_shared_profile(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();

        $this->actingAs($student)->get('/portal/profile')->assertRedirect(route('profile'));
        $this->actingAs($admin)->get('/portal/profile')->assertForbidden();
        $this->actingAs($admin)->get('/profile')->assertOk();
    }

    /**
     * @return list<string>
     */
    private function panelEmails(): array
    {
        return [
            'admin@schoolerp.local',
            'office@schoolerp.local',
            'principal@schoolerp.local',
            'teacher@schoolerp.local',
            'accountant@schoolerp.local',
            'parent@schoolerp.local',
            'student@schoolerp.local',
            'exam@schoolerp.local',
        ];
    }
}
