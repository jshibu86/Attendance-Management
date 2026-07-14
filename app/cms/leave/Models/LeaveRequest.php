<?php

namespace App\cms\leave\Models;

use App\cms\employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use SoftDeletes;

    protected $fillable = ['employee_id','leave_type_id','from_date','to_date','total_days','reason','status','rejection_reason','approved_by','approved_at','document_path'];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'approved_at' => 'datetime'];

    public function employee() { return $this->belongsTo(Employee::class); }
    public function leaveType() { return $this->belongsTo(LeaveType::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
