<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = ['is_enabled', 'student_learning_enabled', 'model', 'monthly_request_limit'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'student_learning_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'is_enabled' => true,
            'student_learning_enabled' => false,
            'model' => config('ai.openai.model'),
            'monthly_request_limit' => 1000,
        ]);
    }
}
