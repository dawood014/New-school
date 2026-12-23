<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('library_authors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('library_publishers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->foreignId('library_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('library_author_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('library_publisher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('isbn')->nullable()->index();
            $table->string('title');
            $table->unsignedInteger('copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->decimal('fine_per_day', 8, 2)->default(10);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->string('borrower_type');
            $table->unsignedBigInteger('borrower_id');
            $table->date('issued_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->string('status')->default('issued');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['borrower_type', 'borrower_id']);
            $table->index(['status', 'due_on']);
        });

        Schema::create('library_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->string('borrower_type');
            $table->unsignedBigInteger('borrower_id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('library_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_loan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('notes')->nullable();
            $table->decimal('charge', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_incidents');
        Schema::dropIfExists('library_reservations');
        Schema::dropIfExists('library_loans');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('library_publishers');
        Schema::dropIfExists('library_authors');
        Schema::dropIfExists('library_categories');
    }
};
