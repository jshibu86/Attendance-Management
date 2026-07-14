<?php

namespace App\cms\employee\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'status', 'shift_id'];

    public function designations() { return $this->hasMany(Designation::class); }
    public function employees() { return $this->hasMany(Employee::class); }
    public function shift() { return $this->belongsTo(\App\cms\shift\Models\Shift::class); }
}