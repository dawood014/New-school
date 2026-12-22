<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_guardians', function (Blueprint $table) {
            if (! Schema::hasColumn('parent_guardians', 'status')) {
                $table->string('status')->default('active')->after('address');
            }
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('module');
            $table->string('original_filename');
            $table->string('stored_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('duplicate_strategy')->default('skip');
            $table->string('status')->default('preview');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->unsignedInteger('successful_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->string('confirm_token', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('payload');
            $table->string('status')->default('valid');
            $table->string('action')->nullable();
            $table->json('errors')->nullable();
            $table->timestamps();
            $table->index(['import_batch_id', 'status']);
        });

        $permissions = [
            ['imports.manage', 'Import records from Excel or CSV', 'imports'],
            ['imports.history', 'View import history', 'imports'],
        ];

        foreach ($permissions as [$slug, $name, $module]) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module]
            );
        }

        $permissionIds = Permission::query()
            ->whereIn('slug', ['imports.manage', 'imports.history'])
            ->pluck('id');

        Role::query()
            ->whereIn('slug', ['super_admin', 'school_admin'])
            ->get()
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($permissionIds));

        $accountant = Role::query()->where('slug', 'accountant')->first();
        $accountant?->permissions()->syncWithoutDetaching($permissionIds);

        $teacher = Role::query()->where('slug', 'teacher')->first();
        $teacher?->permissions()->syncWithoutDetaching($permissionIds);

        $examController = Role::query()->where('slug', 'examination_controller')->first();
        $examController?->permissions()->syncWithoutDetaching($permissionIds);

        $principal = Role::query()->where('slug', 'principal')->first();
        $principal?->permissions()->syncWithoutDetaching($permissionIds);
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');

        if (Schema::hasColumn('parent_guardians', 'status')) {
            Schema::table('parent_guardians', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
