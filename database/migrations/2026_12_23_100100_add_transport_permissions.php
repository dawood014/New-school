<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('permissions')->where('slug', 'transport.manage')->exists()) {
            DB::table('permissions')->insert([
                'slug' => 'transport.manage',
                'name' => 'Manage school transport',
                'module' => 'transport',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionId = DB::table('permissions')->where('slug', 'transport.manage')->value('id');
        foreach (DB::table('roles')->whereIn('slug', ['super_admin', 'school_admin'])->pluck('id') as $roleId) {
            $exists = DB::table('permission_role')->where('permission_id', $permissionId)->where('role_id', $roleId)->exists();
            if (! $exists) {
                DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where('slug', 'transport.manage')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
