<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class SchoolEventRegistration extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_event_id', 'user_id'];
}
