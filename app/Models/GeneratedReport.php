<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedReport extends Model
{
    use BelongsToSchool;

    protected $fillable = ['user_id', 'type', 'title', 'filters', 'payload', 'summary', 'pdf_path'];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
