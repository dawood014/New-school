<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('brand_color')->default('#2563eb');
            $table->string('custom_domain')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->unsignedInteger('storage_used_mb')->default(0);
            $table->timestamps();
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('billing_cycle')->default('monthly');
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('duration_days')->default(30);
            $table->unsignedInteger('trial_days')->default(0);
            $table->unsignedInteger('max_students')->default(500);
            $table->unsignedInteger('max_teachers')->default(50);
            $table->unsignedInteger('max_branches')->default(1);
            $table->unsignedInteger('storage_limit_mb')->default(1024);
            $table->json('modules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('trial');
            $table->timestamps();
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending');
            $table->string('gateway_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->default('general');
            $table->string('priority')->default('medium');
            $table->string('subject');
            $table->text('body');
            $table->string('status')->default('open');
            $table->timestamps();
        });

        Schema::create('support_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        $schoolName = DB::table('school_settings')->value('school_name') ?: 'School ERP Academy';
        $schoolId = DB::table('schools')->insertGetId([
            'name' => $schoolName,
            'slug' => 'default-school',
            'email' => DB::table('school_settings')->value('email'),
            'phone' => DB::table('school_settings')->value('phone'),
            'address' => DB::table('school_settings')->value('address'),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('subscription_plans')->insertGetId([
            'name' => 'Standard',
            'billing_cycle' => 'yearly',
            'price' => 0,
            'duration_days' => 365,
            'trial_days' => 14,
            'max_students' => 2000,
            'max_teachers' => 200,
            'max_branches' => 5,
            'storage_limit_mb' => 5120,
            'modules' => json_encode(['admissions', 'transport', 'library', 'inventory', 'hr', 'payments', 'accounting']),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('subscriptions')->insert([
            'school_id' => $schoolId,
            'subscription_plan_id' => $planId,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tables = [
            'users', 'academic_sessions', 'school_settings', 'school_classes', 'sections', 'subjects',
            'teachers', 'parent_guardians', 'students', 'attendances', 'staff_attendances',
            'fee_types', 'fee_structures', 'fee_invoices', 'examinations', 'notices', 'homeworks',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'school_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unsignedBigInteger('school_id')->nullable()->index();
                });
            }
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'school_id')) {
                DB::table($table)->whereNull('school_id')->update(['school_id' => $schoolId]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('schools');
    }
};
