<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'module', 'original_filename', 'stored_path', 'uploaded_by', 'duplicate_strategy', 'status',
        'total_rows', 'valid_rows', 'invalid_rows', 'duplicate_rows', 'successful_rows', 'failed_rows',
        'processed_rows', 'confirm_token', 'notes', 'confirmed_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }

    public function progressPercent(): int
    {
        if ($this->total_rows < 1) {
            return 0;
        }

        return (int) min(100, round(($this->processed_rows / max($this->valid_rows, 1)) * 100));
    }
}
