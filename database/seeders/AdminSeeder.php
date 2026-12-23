<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['super_admin', 'School Super Admin', 'admin@schoolerp.local'],
            ['school_admin', 'School Administrator', 'office@schoolerp.local'],
            ['principal', 'School Principal', 'principal@schoolerp.local'],
            ['accountant', 'School Accountant', 'accountant@schoolerp.local'],
            ['teacher', 'Ayesha Khan', 'teacher@schoolerp.local'],
            ['examination_controller', 'Examination Controller', 'exam@schoolerp.local'],
            ['student', 'Ahmed Ali', 'student@schoolerp.local'],
            ['parent', 'Imran Ali', 'parent@schoolerp.local'],
        ];

        foreach ($accounts as [$roleSlug, $name, $email]) {
            $role = Role::query()->where('slug', $roleSlug)->first();

            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'role_id' => $role?->id,
                    'school_id' => $roleSlug === 'super_admin' ? null : \App\Models\School::query()->value('id'),
                    'name' => $name,
                    'phone' => '03001234567',
                    'password' => 'password',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
