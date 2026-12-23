<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatabaseBackup extends Model
{
    protected $fillable = ['filename', 'disk_path', 'size_bytes', 'status', 'created_by'];
}
