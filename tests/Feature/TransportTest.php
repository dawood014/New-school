<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\TransportAssignment;
use App\Models\TransportRoute;
use App\Models\TransportVehicle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_admin_can_register_vehicle_route_and_assign_student(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->get('/transport')->assertOk()->assertSee('Transport');

        $this->actingAs($admin)->post('/transport/vehicles', [
            'registration_no' => 'ABC-123',
            'name' => 'Campus Bus',
            'type' => 'bus',
            'capacity' => 30,
        ])->assertRedirect();

        $vehicle = TransportVehicle::query()->where('registration_no', 'ABC-123')->firstOrFail();

        $this->actingAs($admin)->post('/transport/routes', [
            'name' => 'North Route',
            'transport_vehicle_id' => $vehicle->id,
            'monthly_fee' => 2500,
        ])->assertRedirect();

        $route = TransportRoute::query()->where('name', 'North Route')->firstOrFail();

        $this->actingAs($admin)->post('/transport/assign', [
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
        ])->assertRedirect();

        $this->assertTrue(TransportAssignment::query()->where('student_id', $student->id)->where('status', 'active')->exists());
    }

    public function test_student_cannot_open_transport_admin(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $this->actingAs($student)->get('/transport')->assertForbidden();
    }
}
