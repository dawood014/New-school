<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class TransportStaff extends Model
{
    use BelongsToSchool;

    protected $table = 'transport_staff';

    protected $fillable = ['school_id', 'name', 'role', 'phone', 'license_no', 'status'];
}
