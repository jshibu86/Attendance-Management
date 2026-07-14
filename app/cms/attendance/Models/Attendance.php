<?php

namespace App\cms\attendance\Models;

use App\cms\employee\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $fillable = ['employee_id','date','check_in','check_out','status','late_minutes','early_leave_minutes','source','remarks'];
    protected $casts = ['date' => 'date'];

    public function employee() { return $this->belongsTo(Employee::class); }
}