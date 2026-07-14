<?php

namespace App\cms\leave\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'days_allowed_per_year', 'is_paid'];
    protected $casts = ['is_paid' => 'boolean'];

    public function leaveRequests() { return $this->hasMany(LeaveRequest::class); }
}