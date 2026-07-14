<?php

namespace App\cms\employee\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['name', 'date'];
    protected $casts = ['date' => 'date'];
}