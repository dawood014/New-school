<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class DisciplineCategory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'severity'];
}
