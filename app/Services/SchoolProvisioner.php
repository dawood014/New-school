<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\AccountCategory;
use App\Models\FinancialYear;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\DB;

class SchoolProvisioner
{
    public function provision(School $school): void
    {
        DB::transaction(function () use ($school) {
            SchoolSetting::query()->withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id],
                [
                    'school_name' => $school->name,
                    'email' => $school->email,
                    'phone' => $school->phone,
                    'address' => $school->address,
                    'brand_color' => $school->brand_color ?: '#2563eb',
                ]
            );

            AcademicSession::query()->withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'is_current' => true],
                [
                    'name' => now()->year.'-'.(now()->year + 1),
                    'start_date' => now()->startOfYear()->toDateString(),
                    'end_date' => now()->endOfYear()->toDateString(),
                    'is_current' => true,
                ]
            );

            $categories = [
                'asset' => 'Assets',
                'liability' => 'Liabilities',
                'equity' => 'Equity',
                'income' => 'Income',
                'expense' => 'Expenses',
            ];

            $categoryIds = [];
            foreach ($categories as $type => $name) {
                $categoryIds[$type] = AccountCategory::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'name' => $name],
                    ['type' => $type]
                )->id;
            }

            $accounts = [
                ['1000', 'Cash', 'asset', true, false],
                ['1010', 'Bank', 'asset', false, true],
                ['1100', 'Fees Receivable', 'asset', false, false],
                ['2000', 'Accounts Payable', 'liability', false, false],
                ['3000', 'Retained Earnings', 'equity', false, false],
                ['4000', 'Fee Income', 'income', false, false],
                ['4100', 'Other Income', 'income', false, false],
                ['5000', 'Salary Expense', 'expense', false, false],
                ['5100', 'Purchase Expense', 'expense', false, false],
                ['5200', 'General Expense', 'expense', false, false],
            ];

            foreach ($accounts as [$code, $name, $type, $cash, $bank]) {
                Account::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'code' => $code],
                    [
                        'account_category_id' => $categoryIds[$type],
                        'name' => $name,
                        'type' => $type,
                        'is_cash' => $cash,
                        'is_bank' => $bank,
                        'is_active' => true,
                    ]
                );
            }

            FinancialYear::query()->withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'name' => 'FY '.now()->year.'-'.(now()->year + 1)],
                [
                    'starts_on' => now()->month >= 4 ? now()->year.'-04-01' : (now()->year - 1).'-04-01',
                    'ends_on' => now()->month >= 4 ? (now()->year + 1).'-03-31' : now()->year.'-03-31',
                    'is_closed' => false,
                ]
            );
        });
    }
}
