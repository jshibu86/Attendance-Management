<?php

namespace App\cms\shift\Models;

use App\cms\employee\Models\Department;
use App\cms\employee\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'start_time', 'end_time', 'grace_minutes', 'working_days'];
    protected $casts = ['working_days' => 'array'];

    public function employees() { return $this->hasMany(Employee::class); }
    public function departments() { return $this->hasMany(Department::class); }
}