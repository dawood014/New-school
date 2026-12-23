<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class LivePermissionGrant
{
    public static function grant(array $permissions, array $roleSlugs): void
    {
        foreach ($permissions as [$slug, $name, $module]) {
            if (! DB::table('permissions')->where('slug', $slug)->exists()) {
                DB::table('permissions')->insert([
                    'slug' => $slug,
                    'name' => $name,
                    'module' => $module,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
            foreach (DB::table('roles')->whereIn('slug', $roleSlugs)->pluck('id') as $roleId) {
                $exists = DB::table('permission_role')->where('permission_id', $permissionId)->where('role_id', $roleId)->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }
}
