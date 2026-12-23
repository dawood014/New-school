<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['advanced.manage', 'Manage advanced school operations', 'advanced'],
            ['settings.backup', 'Create and download backups', 'settings'],
            ['audit.view', 'View audit logs', 'settings'],
        ], ['super_admin', 'school_admin']);
    }

    public function down(): void
    {
    }
};
