<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('question_banks', 'section_id')) {
                $table->foreignId('section_id')->nullable()->after('school_class_id')->constrained('sections')->nullOnDelete();
            }
            if (! Schema::hasColumn('question_banks', 'negative_marks')) {
                $table->decimal('negative_marks', 8, 2)->default(0)->after('marks');
            }
        });

        Schema::table('online_exams', function (Blueprint $table) {
            if (! Schema::hasColumn('online_exams', 'description')) {
                $table->text('description')->nullable()->after('instructions');
            }
            if (! Schema::hasColumn('online_exams', 'allowed_attempts')) {
                $table->unsignedTinyInteger('allowed_attempts')->default(1)->after('duration_minutes');
            }
            if (! Schema::hasColumn('online_exams', 'negative_marking')) {
                $table->boolean('negative_marking')->default(false)->after('allowed_attempts');
            }
            if (! Schema::hasColumn('online_exams', 'negative_marks')) {
                $table->decimal('negative_marks', 8, 2)->default(0)->after('negative_marking');
            }
            if (! Schema::hasColumn('online_exams', 'randomize_questions')) {
                $table->boolean('randomize_questions')->default(false)->after('negative_marks');
            }
            if (! Schema::hasColumn('online_exams', 'randomize_options')) {
                $table->boolean('randomize_options')->default(false)->after('randomize_questions');
            }
            if (! Schema::hasColumn('online_exams', 'question_count')) {
                $table->unsignedInteger('question_count')->nullable()->after('randomize_options');
            }
        });

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            if (! Schema::hasIndex('online_exam_attempts', 'online_exam_attempts_online_exam_id_index')) {
                $table->index('online_exam_id', 'online_exam_attempts_online_exam_id_index');
            }
        });

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            if (Schema::hasIndex('online_exam_attempts', 'online_exam_attempts_online_exam_id_student_id_unique')) {
                $table->dropUnique(['online_exam_id', 'student_id']);
            }
        });

        Schema::table('online_exam_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('online_exam_attempts', 'attempt_number')) {
                $table->unsignedTinyInteger('attempt_number')->default(1)->after('student_id');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'last_activity_at')) {
                $table->timestamp('last_activity_at')->nullable()->after('expires_at');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'question_order')) {
                $table->json('question_order')->nullable()->after('last_activity_at');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'option_orders')) {
                $table->json('option_orders')->nullable()->after('question_order');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'review_flags')) {
                $table->json('review_flags')->nullable()->after('option_orders');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'restricted_until')) {
                $table->timestamp('restricted_until')->nullable()->after('review_flags');
            }
            if (! Schema::hasColumn('online_exam_attempts', 'extra_seconds')) {
                $table->unsignedInteger('extra_seconds')->default(0)->after('restricted_until');
            }
            if (! Schema::hasIndex('online_exam_attempts', 'exam_student_attempt_unique')) {
                $table->unique(['online_exam_id', 'student_id', 'attempt_number'], 'exam_student_attempt_unique');
            }
        });

        if (! Schema::hasTable('online_exam_events')) {
        Schema::create('online_exam_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('online_exam_id')->constrained('online_exams')->cascadeOnDelete();
            $table->foreignId('online_exam_attempt_id')->constrained('online_exam_attempts')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->string('details')->nullable();
            $table->timestamps();
            $table->index(['online_exam_id', 'created_at']);
        });
        }

        if (! Schema::hasTable('online_exam_restrictions')) {
        Schema::create('online_exam_restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('online_exam_id')->constrained('online_exams')->cascadeOnDelete();
            $table->foreignId('online_exam_attempt_id')->constrained('online_exam_attempts')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason');
            $table->unsignedInteger('duration_seconds')->default(120);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('released_at')->nullable();
            $table->string('release_type')->nullable();
            $table->timestamps();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_restrictions');
        Schema::dropIfExists('online_exam_events');
    }
};
