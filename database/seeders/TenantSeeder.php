<?php

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $schoolId = School::query()->value('id');
        if (! $schoolId) {
            return;
        }

        foreach (Schema::getTableListing() as $table) {
            $table = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'school_id')) {
                continue;
            }
            if (in_array($table, ['schools', 'subscriptions', 'support_tickets'], true)) {
                continue;
            }

            $query = DB::table($table)->whereNull('school_id');
            if ($table === 'users') {
                $superRoleId = DB::table('roles')->where('slug', 'super_admin')->value('id');
                $query->where(function ($inner) use ($superRoleId) {
                    $inner->whereNull('role_id')->orWhere('role_id', '!=', $superRoleId);
                });
            }
            $query->update(['school_id' => $schoolId]);
        }
    }
}
