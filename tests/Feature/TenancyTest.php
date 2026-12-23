<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FeeInvoice;
use App\Models\LibraryBook;
use App\Models\Role;
use App\Models\School;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_school_admin_cannot_open_another_schools_student_and_expired_subscription_is_blocked(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $ownStudent = Student::query()->firstOrFail();

        $otherSchool = School::query()->create([
            'name' => 'Other Academy',
            'slug' => 'other-academy',
            'status' => 'active',
        ]);
        $plan = SubscriptionPlan::query()->firstOrFail();
        Subscription::query()->create([
            'school_id' => $otherSchool->id,
            'subscription_plan_id' => $plan->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
            'status' => 'active',
        ]);

        $foreign = Student::query()->withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'academic_session_id' => $ownStudent->academic_session_id,
            'school_class_id' => $ownStudent->school_class_id,
            'section_id' => $ownStudent->section_id,
            'admission_no' => 'ADM-FOREIGN-1',
            'first_name' => 'Foreign',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get('/students/'.$ownStudent->id)->assertOk();
        $this->actingAs($admin)->get('/students/'.$foreign->id)->assertNotFound();

        Subscription::query()->where('school_id', $admin->school_id)->update([
            'ends_on' => now()->subDay()->toDateString(),
            'status' => 'expired',
        ]);

        $this->actingAs($admin->fresh())->get('/dashboard')->assertForbidden();
        $this->actingAs($admin->fresh())->get('/profile')->assertOk();
    }

    public function test_super_admin_can_register_a_school(): void
    {
        $super = User::query()->where('email', 'admin@schoolerp.local')->firstOrFail();
        $plan = SubscriptionPlan::query()->firstOrFail();

        $this->actingAs($super)->post('/platform/schools', [
            'name' => 'New Horizon School',
            'admin_name' => 'Horizon Admin',
            'admin_email' => 'horizon.admin@schoolerp.local',
            'admin_password' => 'password123',
            'subscription_plan_id' => $plan->id,
        ])->assertRedirect();

        $this->assertTrue(School::query()->where('name', 'New Horizon School')->exists());
        $this->assertTrue(User::query()->where('email', 'horizon.admin@schoolerp.local')->exists());
        $this->assertSame('school_admin', User::query()->where('email', 'horizon.admin@schoolerp.local')->first()->role->slug);
        $school = School::query()->where('name', 'New Horizon School')->firstOrFail();
        $this->assertTrue(Account::query()->withoutGlobalScopes()->where('school_id', $school->id)->where('code', '1000')->exists());
    }

    public function test_school_admin_cannot_see_another_schools_library_or_invoice(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $otherSchool = School::query()->create([
            'name' => 'Isolation Academy',
            'slug' => 'isolation-academy',
            'status' => 'active',
        ]);

        $foreignBook = LibraryBook::query()->withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'title' => 'Secret Atlas',
            'copies' => 1,
            'available_copies' => 1,
            'fine_per_day' => 10,
            'status' => 'active',
        ]);

        $ownStudent = Student::query()->firstOrFail();
        $foreignInvoice = FeeInvoice::query()->withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'invoice_no' => 'INV-FOREIGN-1',
            'student_id' => $ownStudent->id,
            'academic_session_id' => $ownStudent->academic_session_id,
            'billing_month' => '2026-12',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'subtotal' => 100,
            'discount' => 0,
            'scholarship' => 0,
            'total_amount' => 100,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->actingAs($admin)->get('/library')->assertOk()->assertDontSee('Secret Atlas');
        $this->actingAs($admin)->post('/library/issue', [
            'library_book_id' => $foreignBook->id,
            'borrower' => 'student:'.$ownStudent->id,
            'due_on' => now()->addDays(7)->toDateString(),
        ])->assertNotFound();
        $this->actingAs($admin)->get('/fees/'.$foreignInvoice->id)->assertNotFound();
    }
}
