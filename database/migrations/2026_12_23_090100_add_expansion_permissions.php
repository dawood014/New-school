<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['admissions.view', 'View admission applications', 'admissions'],
            ['admissions.manage', 'Manage admission applications', 'admissions'],
        ];

        foreach ($permissions as [$slug, $name, $module]) {
            $existing = DB::table('permissions')->where('slug', $slug)->first();
            if (! $existing) {
                DB::table('permissions')->insert([
                    'slug' => $slug,
                    'name' => $name,
                    'module' => $module,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $permissionIds = DB::table('permissions')->whereIn('slug', ['admissions.view', 'admissions.manage'])->pluck('id', 'slug');
        $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'school_admin', 'principal'])->pluck('id', 'slug');

        foreach ($roles as $roleSlug => $roleId) {
            foreach ($permissionIds as $slug => $permissionId) {
                if ($roleSlug === 'principal' && $slug === 'admissions.manage') {
                    // Principal can review admissions.
                }
                $exists = DB::table('permission_role')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $roleId)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('slug', ['admissions.view', 'admissions.manage'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
