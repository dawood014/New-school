@extends('layouts.app')
@section('title', 'Transport')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search vehicles">
            <select class="erp-input w-40" name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <a class="erp-btn-secondary" href="{{ route('transport.report') }}">Transport report</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('transport.vehicles.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Register vehicle</h3>
            <input class="erp-input" name="registration_no" placeholder="Registration no" required>
            <input class="erp-input" name="name" placeholder="Vehicle name" required>
            <select class="erp-input" name="type"><option value="bus">Bus</option><option value="van">Van</option><option value="coaster">Coaster</option><option value="car">Car</option></select>
            <input class="erp-input" type="number" name="capacity" placeholder="Capacity" required>
            <button class="erp-btn md:col-span-2" type="submit">Save vehicle</button>
        </form>
        <form method="POST" action="{{ route('transport.staff.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Driver / conductor</h3>
            <input class="erp-input" name="name" placeholder="Full name" required>
            <select class="erp-input" name="role"><option value="driver">Driver</option><option value="conductor">Conductor</option></select>
            <input class="erp-input" name="phone" placeholder="Phone" required>
            <input class="erp-input" name="license_no" placeholder="License no">
            <button class="erp-btn md:col-span-2" type="submit">Save staff</button>
        </form>
        <form method="POST" action="{{ route('transport.routes.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Route</h3>
            <input class="erp-input" name="name" placeholder="Route name" required>
            <input class="erp-input" type="number" step="0.01" name="monthly_fee" placeholder="Monthly fee" required>
            <select class="erp-input" name="transport_vehicle_id"><option value="">Vehicle</option>@foreach ($vehicleOptions as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select>
            <select class="erp-input" name="driver_id"><option value="">Driver</option>@foreach ($staff->where('role','driver') as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select>
            <select class="erp-input md:col-span-2" name="conductor_id"><option value="">Conductor</option>@foreach ($staff->where('role','conductor') as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select>
            <button class="erp-btn md:col-span-2" type="submit">Save route</button>
        </form>
        <form method="POST" action="{{ route('transport.stops.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Route stop</h3>
            <select class="erp-input" name="transport_route_id" required><option value="">Route</option>@foreach ($routes as $route)<option value="{{ $route->id }}">{{ $route->name }}</option>@endforeach</select>
            <input class="erp-input" name="name" placeholder="Stop name" required>
            <input class="erp-input" type="number" name="stop_order" value="1" required>
            <input class="erp-input" type="time" name="pickup_time">
            <button class="erp-btn md:col-span-2" type="submit">Save stop</button>
        </form>
        <form method="POST" action="{{ route('transport.assign') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Assign student</h3>
            <select class="erp-input" name="student_id" required><option value="">Student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
            <select class="erp-input" name="transport_route_id" required><option value="">Route</option>@foreach ($routes as $route)<option value="{{ $route->id }}">{{ $route->name }}</option>@endforeach</select>
            <select class="erp-input md:col-span-2" name="transport_stop_id"><option value="">Stop</option>@foreach ($routes as $route)@foreach ($route->stops as $stop)<option value="{{ $stop->id }}">{{ $route->name }} · {{ $stop->name }}</option>@endforeach @endforeach</select>
            <button class="erp-btn md:col-span-2" type="submit">Assign</button>
        </form>
        <form method="POST" action="{{ route('transport.fees.generate') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Monthly transport fees</h3>
            <input class="erp-input" type="month" name="billing_month" value="{{ now()->format('Y-m') }}" required>
            <button class="erp-btn" type="submit">Generate fee records</button>
        </form>
        <form method="POST" action="{{ route('transport.maintenance.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Vehicle maintenance</h3>
            <select class="erp-input" name="transport_vehicle_id" required><option value="">Vehicle</option>@foreach ($vehicleOptions as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="service_date" value="{{ now()->toDateString() }}" required>
            <input class="erp-input md:col-span-2" name="description" placeholder="Work performed" required>
            <input class="erp-input" type="number" step="0.01" name="cost" placeholder="Cost" required>
            <button class="erp-btn" type="submit">Save maintenance</button>
        </form>
        <form method="POST" action="{{ route('transport.fuel.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Fuel expense</h3>
            <select class="erp-input" name="transport_vehicle_id" required><option value="">Vehicle</option>@foreach ($vehicleOptions as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select>
            <input class="erp-input" type="date" name="filled_on" value="{{ now()->toDateString() }}" required>
            <input class="erp-input" type="number" step="0.01" name="litres" placeholder="Litres" required>
            <input class="erp-input" type="number" step="0.01" name="cost" placeholder="Cost" required>
            <button class="erp-btn md:col-span-2" type="submit">Save fuel expense</button>
        </form>
        <form method="POST" action="{{ route('transport.documents.store') }}" enctype="multipart/form-data" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Vehicle document</h3>
            <select class="erp-input" name="transport_vehicle_id" required><option value="">Vehicle</option>@foreach ($vehicleOptions as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select>
            <input class="erp-input" name="title" placeholder="Document title" required>
            <input class="erp-input" type="file" name="document" required>
            <input class="erp-input" type="date" name="expires_on">
            <button class="erp-btn md:col-span-2" type="submit">Upload document</button>
        </form>
        <form method="POST" action="{{ route('transport.attendance.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Transport attendance</h3>
            <select class="erp-input md:col-span-2" name="transport_assignment_id" required>
                <option value="">Assigned student</option>
                @foreach ($assignments as $assignment)
                    <option value="{{ $assignment->id }}">{{ $assignment->student?->fullName() }} · {{ $assignment->route?->name }}</option>
                @endforeach
            </select>
            <input class="erp-input" type="date" name="attendance_date" value="{{ now()->toDateString() }}" required>
            <select class="erp-input" name="trip"><option value="morning">Morning</option><option value="evening">Evening</option></select>
            <select class="erp-input" name="status"><option value="present">Present</option><option value="absent">Absent</option></select>
            <button class="erp-btn" type="submit">Save attendance</button>
        </form>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Vehicle</th><th>Type</th><th>Capacity</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($vehicles as $vehicle)
                <tr><td>{{ $vehicle->registration_no }} · {{ $vehicle->name }}</td><td>{{ ucfirst($vehicle->type) }}</td><td>{{ $vehicle->capacity }}</td><td>{{ ucfirst($vehicle->status) }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No vehicles registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $vehicles->links() }}</div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Route</th><th>Stop</th></tr></thead>
            <tbody>
            @forelse ($assignments as $assignment)
                <tr><td>{{ $assignment->student?->fullName() }}</td><td>{{ $assignment->route?->name }}</td><td>{{ $assignment->stop?->name ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-8 text-center text-slate-500">No student assignments.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Student</th><th>Month</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($fees as $fee)
                <tr>
                    <td>{{ $fee->student?->fullName() }}</td>
                    <td>{{ $fee->billing_month }}</td>
                    <td>{{ number_format($fee->amount, 2) }}</td>
                    <td>{{ ucfirst($fee->status) }}</td>
                    <td class="text-right">
                        @if ($fee->status !== 'paid')
                            <form method="POST" action="{{ route('transport.fees.paid', $fee) }}">@csrf<button class="erp-btn-secondary" type="submit">Mark paid</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No transport fee records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $fees->links() }}</div>
@endsection
