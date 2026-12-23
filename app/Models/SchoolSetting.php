<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_name',
        'email',
        'phone',
        'address',
        'logo_path',
        'academic_session_id',
        'school_id',
        'brand_color',
        'report_header',
    ];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public static function current(): self
    {
        $query = static::query();
        $schoolId = auth()->user()?->school_id;

        if (! $schoolId) {
            $slug = request()->string('school')->toString();
            $schoolId = ($slug !== '' ? School::query()->where('slug', $slug)->value('id') : null)
                ?: School::query()->where('slug', 'default-school')->value('id')
                ?: School::query()->value('id');
        }

        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        return $query->first() ?? static::query()->create([
            'school_id' => $schoolId,
            'school_name' => School::query()->find($schoolId)?->name ?: config('app.name', 'School ERP'),
        ]);
    }
}
