<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['accounting.manage', 'Manage accounting and financial reports', 'accounting'],
        ], ['super_admin', 'school_admin', 'accountant']);
    }

    public function down(): void
    {
    }
};
