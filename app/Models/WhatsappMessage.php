<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'to_phone', 'recipient_name', 'category', 'template', 'body', 'related_type', 'related_id',
        'status', 'provider_message_id', 'error', 'created_by', 'approved_by', 'approved_at', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
