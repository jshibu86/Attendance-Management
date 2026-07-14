<?php

namespace App\cms\permission_request\Models;

use App\cms\employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PermissionRequest extends Model
{
    use SoftDeletes;

    protected $fillable = ['employee_id','date','from_time','to_time','reason','status','rejection_reason','approved_by','approved_at'];
    protected $casts = ['date' => 'date', 'approved_at' => 'datetime'];

    public function employee() { return $this->belongsTo(Employee::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
