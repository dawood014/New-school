<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    use BelongsToSchool;

    protected $fillable = ['to_phone', 'body', 'status', 'provider_reference', 'failure_reason'];
}
