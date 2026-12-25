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
        if (Schema::hasTable('staff_attendances')) {
            Schema::table('staff_attendances', function (Blueprint $table) {
                if (! Schema::hasColumn('staff_attendances', 'check_in')) {
                    $table->time('check_in')->nullable()->after('status');
                }
                if (! Schema::hasColumn('staff_attendances', 'check_out')) {
                    $table->time('check_out')->nullable()->after('check_in');
                }
            });
        }

        if (Schema::hasTable('question_banks')) {
            Schema::table('question_banks', function (Blueprint $table) {
                if (! Schema::hasColumn('question_banks', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('question_banks', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('submitted_at');
                }
                if (! Schema::hasColumn('question_banks', 'reviewed_by')) {
                    $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('question_banks', 'review_remarks')) {
                    $table->text('review_remarks')->nullable()->after('reviewed_by');
                }
            });
        }

        if (! Schema::hasTable('question_bank_reviews')) {
            Schema::create('question_bank_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('status');
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        LivePermissionGrant::grant([
            ['online_exams.quiz', 'Create and manage class quizzes', 'exams'],
        ], ['teacher']);

        $manageId = DB::table('permissions')->where('slug', 'online_exams.manage')->value('id');
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        if ($manageId && $teacherRoleId) {
            DB::table('permission_role')
                ->where('permission_id', $manageId)
                ->where('role_id', $teacherRoleId)
                ->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('question_bank_reviews');
    }
};
