<?php

use App\Support\LivePermissionGrant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        LivePermissionGrant::grant([
            ['communication.use', 'Use parent-teacher communication', 'communication'],
            ['communication.manage', 'Manage parent-teacher communication', 'communication'],
            ['discipline.view', 'View discipline records', 'discipline'],
            ['discipline.manage', 'Manage discipline records', 'discipline'],
        ], ['super_admin', 'school_admin', 'principal']);

        LivePermissionGrant::grant([
            ['communication.use', 'Use parent-teacher communication', 'communication'],
            ['discipline.view', 'View discipline records', 'discipline'],
        ], ['teacher', 'parent']);
    }

    public function down(): void
    {
    }
};
