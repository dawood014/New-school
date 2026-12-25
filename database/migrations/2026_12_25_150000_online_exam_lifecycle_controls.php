<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_exams', function (Blueprint $table) {
            if (! Schema::hasColumn('online_exams', 'announced_at')) {
                $table->timestamp('announced_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('online_exams', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('announced_at');
            }
            if (! Schema::hasColumn('online_exams', 'paused_at')) {
                $table->timestamp('paused_at')->nullable()->after('started_at');
            }
            if (! Schema::hasColumn('online_exams', 'stopped_at')) {
                $table->timestamp('stopped_at')->nullable()->after('paused_at');
            }
            if (! Schema::hasColumn('online_exams', 'stopped_by')) {
                $table->foreignId('stopped_by')->nullable()->after('stopped_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('online_exam_attempts', 'skipped_flags')) {
                $table->json('skipped_flags')->nullable()->after('review_flags');
            }
        });
    }

    public function down(): void
    {
        // Additive lifecycle columns are retained to preserve examination history.
    }
};
