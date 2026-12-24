<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communication_threads', function (Blueprint $table) {
            $table->dropForeign(['parent_user_id']);
        });

        Schema::table('communication_threads', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_user_id')->nullable()->change();
        });

        Schema::table('communication_threads', function (Blueprint $table) {
            $table->foreign('parent_user_id')->references('id')->on('users')->nullOnDelete();
        });

        if (! Schema::hasTable('notice_notifications')) {
            Schema::create('notice_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['notice_id', 'user_id']);
            });
        }

        LivePermissionGrant::grant([
            ['ai.assistant', 'Use software assistant', 'assistant'],
        ], ['teacher', 'accountant', 'student', 'parent', 'principal', 'examination_controller']);

        LivePermissionGrant::grant([
            ['notices.manage', 'Manage notices', 'notices'],
        ], ['accountant']);

        $permissionId = DB::table('permissions')->where('slug', 'imports.manage')->value('id');
        if ($permissionId) {
            $roleIds = DB::table('roles')->whereIn('slug', ['accountant', 'teacher'])->pluck('id');
            DB::table('permission_role')
                ->where('permission_id', $permissionId)
                ->whereIn('role_id', $roleIds)
                ->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_notifications');
    }
};
