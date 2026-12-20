<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSetting extends Model
{
    protected $fillable = [
        'school_name',
        'email',
        'phone',
        'address',
        'logo_path',
        'academic_session_id',
    ];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'school_name' => config('app.name', 'School ERP'),
        ]);
    }
}
