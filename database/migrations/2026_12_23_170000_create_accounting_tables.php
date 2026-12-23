<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
        });

        Schema::create('account_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type');
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_category_id')->constrained()->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type');
            $table->boolean('is_cash')->default(false);
            $table->boolean('is_bank')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('journal_no')->unique();
            $table->date('entry_date');
            $table->string('memo')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('reversed_journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $now = now();
        $categories = [
            ['Assets', 'asset'],
            ['Liabilities', 'liability'],
            ['Equity', 'equity'],
            ['Income', 'income'],
            ['Expenses', 'expense'],
        ];
        foreach ($categories as [$name, $type]) {
            DB::table('account_categories')->insert([
                'name' => $name,
                'type' => $type,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $ids = DB::table('account_categories')->pluck('id', 'type');
        $accounts = [
            ['1000', 'Cash', 'asset', true, false],
            ['1010', 'Bank', 'asset', false, true],
            ['1100', 'Fees Receivable', 'asset', false, false],
            ['2000', 'Accounts Payable', 'liability', false, false],
            ['3000', 'Retained Earnings', 'equity', false, false],
            ['4000', 'Fee Income', 'income', false, false],
            ['4100', 'Other Income', 'income', false, false],
            ['5000', 'Salary Expense', 'expense', false, false],
            ['5100', 'Purchase Expense', 'expense', false, false],
            ['5200', 'General Expense', 'expense', false, false],
        ];
        foreach ($accounts as [$code, $name, $type, $cash, $bank]) {
            DB::table('accounts')->insert([
                'account_category_id' => $ids[$type],
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'is_cash' => $cash,
                'is_bank' => $bank,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('financial_years')->insert([
            'name' => 'FY 2026-2027',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_closed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('account_categories');
        Schema::dropIfExists('financial_years');
    }
};
