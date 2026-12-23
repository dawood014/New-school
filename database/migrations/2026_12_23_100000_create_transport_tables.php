<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_vehicles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('registration_no')->unique();
            $table->string('name');
            $table->string('type')->default('bus');
            $table->unsignedInteger('capacity')->default(30);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('transport_staff', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('name');
            $table->string('role');
            $table->string('phone');
            $table->string('license_no')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('name');
            $table->foreignId('transport_vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('transport_staff')->nullOnDelete();
            $table->foreignId('conductor_id')->nullable()->constrained('transport_staff')->nullOnDelete();
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('transport_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('stop_order')->default(1);
            $table->time('pickup_time')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_stop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });

        Schema::create('transport_fee_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();
            $table->string('billing_month');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('unpaid');
            $table->timestamps();
            $table->unique(['student_id', 'billing_month']);
        });

        Schema::create('transport_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('service_date');
            $table->string('description');
            $table->decimal('cost', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('transport_fuel_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('filled_on');
            $table->decimal('litres', 8, 2);
            $table->decimal('cost', 12, 2);
            $table->timestamps();
        });

        Schema::create('transport_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->date('expires_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_documents');
        Schema::dropIfExists('transport_fuel_expenses');
        Schema::dropIfExists('transport_maintenances');
        Schema::dropIfExists('transport_fee_records');
        Schema::dropIfExists('transport_assignments');
        Schema::dropIfExists('transport_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('transport_staff');
        Schema::dropIfExists('transport_vehicles');
    }
};
