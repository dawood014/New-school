<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class SchoolUnique
{
    public static function rule(string $table, string $column, mixed $ignoreId = null): Unique
    {
        $rule = Rule::unique($table, $column)->where(function ($query) {
            $schoolId = auth()->user()?->school_id;
            if ($schoolId) {
                $query->where('school_id', $schoolId);
            }
        });

        if ($ignoreId) {
            $rule->ignore($ignoreId);
        }

        return $rule;
    }
}
