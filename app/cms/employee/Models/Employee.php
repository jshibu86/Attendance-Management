<?php

namespace App\cms\employee\Models;

use App\cms\attendance\Models\Attendance;
use App\cms\leave\Models\LeaveRequest;
use App\cms\permission_request\Models\PermissionRequest;
use App\cms\shift\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id','employee_code','department_id','designation_id','shift_id','phone','joining_date','status','profile_photo'];
    protected $casts = ['joining_date' => 'date'];

    public function user() { return $this->belongsTo(User::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function designation() { return $this->belongsTo(Designation::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function leaveRequests() { return $this->hasMany(LeaveRequest::class); }
    public function permissionRequests() { return $this->hasMany(PermissionRequest::class); }

    public function effectiveShift()
    {
        return $this->shift ?: optional($this->department)->shift;
    }
}