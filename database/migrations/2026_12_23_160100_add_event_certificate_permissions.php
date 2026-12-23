<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['events.view', 'View school calendar', 'events'],
            ['events.manage', 'Manage school events', 'events'],
            ['certificates.manage', 'Manage certificates and documents', 'certificates'],
        ], ['super_admin', 'school_admin', 'principal']);

        LivePermissionGrant::grant([
            ['events.view', 'View school calendar', 'events'],
        ], ['teacher', 'student', 'parent', 'accountant', 'examination_controller']);
    }

    public function down(): void
    {
    }
};
