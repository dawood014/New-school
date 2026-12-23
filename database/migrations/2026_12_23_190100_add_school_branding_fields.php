<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('school_settings', 'brand_color')) {
                $table->string('brand_color')->nullable();
            }
            if (! Schema::hasColumn('school_settings', 'report_header')) {
                $table->string('report_header')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (Schema::hasColumn('school_settings', 'report_header')) {
                $table->dropColumn('report_header');
            }
            if (Schema::hasColumn('school_settings', 'brand_color')) {
                $table->dropColumn('brand_color');
            }
        });
    }
};
