<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'user_id', 'category', 'priority', 'subject', 'body', 'status'];

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
