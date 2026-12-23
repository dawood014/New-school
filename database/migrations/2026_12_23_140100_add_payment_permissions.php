<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['payments.manage', 'Manage online payments', 'payments'],
        ], ['super_admin', 'school_admin', 'accountant']);
    }

    public function down(): void
    {
    }
};
