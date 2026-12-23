<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\TransportAssignment;
use App\Models\TransportAttendance;
use App\Models\TransportFeeRecord;
use App\Models\TransportRoute;
use App\Models\TransportStaff;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransportController extends Controller
{
    public function index(Request $request): View
    {
        return view('transport.index', [
            'vehicles' => TransportVehicle::query()
                ->when($request->search, fn ($q, $s) => $q->where('registration_no', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"))
                ->when($request->status, fn ($q, $status) => $q->where('status', $status))
                ->latest()
                ->paginate(10, ['*'], 'vehicles')
                ->withQueryString(),
            'vehicleOptions' => TransportVehicle::query()->where('status', 'active')->orderBy('registration_no')->get(),
            'staff' => TransportStaff::query()->latest()->get(),
            'routes' => TransportRoute::query()->with(['vehicle', 'driver', 'stops', 'assignments'])->latest()->get(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'assignments' => TransportAssignment::query()->with(['student', 'route', 'stop'])->where('status', 'active')->latest()->get(),
            'fees' => TransportFeeRecord::query()->with(['student', 'route'])->latest()->paginate(15, ['*'], 'fees')->withQueryString(),
            'maintenances' => DB::table('transport_maintenances')->latest()->limit(10)->get(),
            'fuels' => DB::table('transport_fuel_expenses')->latest()->limit(10)->get(),
            'documents' => DB::table('transport_documents')->latest()->limit(10)->get(),
            'attendances' => TransportAttendance::query()->with('student')->latest('attendance_date')->limit(20)->get(),
        ]);
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_no' => ['required', 'string', 'max:50', SchoolUnique::rule('transport_vehicles', 'registration_no')],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:bus,van,coaster,car'],
            'capacity' => ['required', 'integer', 'min:1', 'max:80'],
        ]);
        TransportVehicle::query()->create($data + ['status' => 'active']);
        ActivityLog::record('transport.vehicle', 'Registered vehicle '.$data['registration_no']);

        return back()->with('success', 'Vehicle saved.');
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:driver,conductor'],
            'phone' => ['required', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:50'],
        ]);
        TransportStaff::query()->create($data + ['status' => 'active']);

        return back()->with('success', 'Transport staff saved.');
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'transport_vehicle_id' => ['nullable', 'exists:transport_vehicles,id'],
            'driver_id' => ['nullable', 'exists:transport_staff,id'],
            'conductor_id' => ['nullable', 'exists:transport_staff,id'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
        ]);
        TransportRoute::query()->create($data + ['status' => 'active']);

        return back()->with('success', 'Route saved.');
    }

    public function storeStop(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transport_route_id' => ['required', 'exists:transport_routes,id'],
            'name' => ['required', 'string', 'max:120'],
            'stop_order' => ['required', 'integer', 'min:1'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
        ]);
        TransportStop::query()->create($data);

        return back()->with('success', 'Stop saved.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'transport_route_id' => ['required', 'exists:transport_routes,id'],
            'transport_stop_id' => ['nullable', 'exists:transport_stops,id'],
        ]);

        $route = TransportRoute::query()->with('vehicle')->findOrFail($data['transport_route_id']);
        $activeCount = TransportAssignment::query()->where('transport_route_id', $route->id)->where('status', 'active')->count();
        if ($route->vehicle && $activeCount >= $route->vehicle->capacity) {
            return back()->with('error', 'This vehicle is already at capacity.');
        }

        if (! empty($data['transport_stop_id'])) {
            $stopBelongs = TransportStop::query()
                ->where('id', $data['transport_stop_id'])
                ->where('transport_route_id', $route->id)
                ->exists();
            if (! $stopBelongs) {
                return back()->with('error', 'The selected stop does not belong to this route.');
            }
        }

        TransportAssignment::query()->where('student_id', $data['student_id'])->where('status', 'active')->update(['status' => 'inactive']);
        TransportAssignment::query()->create($data + ['status' => 'active']);
        ActivityLog::record('transport.assigned', 'Assigned student '.$data['student_id'].' to route '.$route->name);

        return back()->with('success', 'Student assigned to route.');
    }

    public function generateFees(Request $request): RedirectResponse
    {
        $data = $request->validate(['billing_month' => ['required', 'date_format:Y-m']]);
        $created = 0;
        foreach (TransportAssignment::query()->with('route')->where('status', 'active')->get() as $assignment) {
            $record = TransportFeeRecord::query()->firstOrCreate(
                ['student_id' => $assignment->student_id, 'billing_month' => $data['billing_month']],
                ['transport_route_id' => $assignment->transport_route_id, 'amount' => $assignment->route?->monthly_fee ?? 0, 'status' => 'unpaid']
            );
            if ($record->wasRecentlyCreated) {
                $created++;
            }
        }

        return back()->with('success', $created.' transport fee record(s) generated.');
    }

    public function markFeePaid(TransportFeeRecord $fee): RedirectResponse
    {
        $fee->update(['status' => 'paid']);
        ActivityLog::record('transport.fee_paid', 'Marked transport fee '.$fee->id.' as paid');

        return back()->with('success', 'Transport fee marked as paid.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transport_vehicle_id' => ['required', 'exists:transport_vehicles,id'],
            'service_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
        ]);
        DB::table('transport_maintenances')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Maintenance record saved.');
    }

    public function storeFuel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transport_vehicle_id' => ['required', 'exists:transport_vehicles,id'],
            'filled_on' => ['required', 'date'],
            'litres' => ['required', 'numeric', 'min:0.1'],
            'cost' => ['required', 'numeric', 'min:0'],
        ]);
        DB::table('transport_fuel_expenses')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Fuel expense saved.');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transport_vehicle_id' => ['required', 'exists:transport_vehicles,id'],
            'title' => ['required', 'string', 'max:120'],
            'document' => ['required', 'file', 'max:4096'],
            'expires_on' => ['nullable', 'date'],
        ]);
        DB::table('transport_documents')->insert([
            'transport_vehicle_id' => $data['transport_vehicle_id'],
            'title' => $data['title'],
            'file_path' => $request->file('document')->store('transport', 'local'),
            'expires_on' => $data['expires_on'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Vehicle document saved.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transport_assignment_id' => ['required', 'exists:transport_assignments,id'],
            'attendance_date' => ['required', 'date'],
            'trip' => ['required', 'in:morning,evening'],
            'status' => ['required', 'in:present,absent'],
        ]);

        $assignment = TransportAssignment::query()->where('id', $data['transport_assignment_id'])->where('status', 'active')->firstOrFail();

        TransportAttendance::query()->updateOrCreate(
            [
                'student_id' => $assignment->student_id,
                'attendance_date' => $data['attendance_date'],
                'trip' => $data['trip'],
            ],
            [
                'transport_assignment_id' => $assignment->id,
                'status' => $data['status'],
                'marked_by' => auth()->id(),
            ]
        );

        return back()->with('success', 'Transport attendance saved.');
    }

    public function report(): View
    {
        return view('transport.report', [
            'vehicles' => TransportVehicle::query()->count(),
            'routes' => TransportRoute::query()->count(),
            'assigned' => TransportAssignment::query()->where('status', 'active')->count(),
            'unpaid' => TransportFeeRecord::query()->where('status', 'unpaid')->sum('amount'),
            'maintenance' => DB::table('transport_maintenances')->sum('cost'),
            'fuel' => DB::table('transport_fuel_expenses')->sum('cost'),
            'feeRows' => TransportFeeRecord::query()->with(['student', 'route'])->latest()->paginate(20),
        ]);
    }
}
