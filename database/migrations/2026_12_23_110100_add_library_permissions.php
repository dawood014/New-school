<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['library.manage', 'Manage library', 'library'],
        ], ['super_admin', 'school_admin']);
    }

    public function down(): void
    {
        // Permissions remain available; removing them would break live role maps.
    }
};
