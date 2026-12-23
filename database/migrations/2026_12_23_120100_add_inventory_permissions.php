<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['inventory.manage', 'Manage inventory and assets', 'inventory'],
        ], ['super_admin', 'school_admin']);
    }

    public function down(): void
    {
    }
};
