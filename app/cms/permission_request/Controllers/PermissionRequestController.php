<?php

namespace App\cms\permission_request\Controllers;

use App\cms\attendance\Models\Attendance;
use App\cms\employee\Models\Employee;
use App\cms\permission_request\Models\PermissionRequest;
use App\cms\permission_request\Requests\PermissionRequestRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PermissionRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = PermissionRequest::with('employee.user')->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(12)->withQueryString();
        return view('cms.permission_request.index', compact('requests'));
    }

    public function create() { return view('cms.permission_request.form', ['requestModel' => new PermissionRequest(), 'employees' => Employee::with('user')->get()]); }
    public function store(PermissionRequestRequest $request) { PermissionRequest::create($request->validated() + ['status' => 'pending']); return redirect()->route('permission-requests.index')->with('success','Permission request submitted.'); }
    public function approve(PermissionRequest $permissionRequest)
    {
        $permissionRequest->update(['status' => 'approved', 'rejection_reason' => null, 'approved_by' => auth()->id(), 'approved_at' => now()]);
        $attendance = Attendance::firstOrNew(['employee_id' => $permissionRequest->employee_id, 'date' => $permissionRequest->date->toDateString()]);
        $attendance->remarks = trim(($attendance->remarks ? $attendance->remarks.'; ' : '').'Approved short permission '.$permissionRequest->from_time.'-'.$permissionRequest->to_time);
        $attendance->late_minutes = 0;
        $attendance->early_leave_minutes = 0;
        $attendance->save();
        return back()->with('success','Permission approved and attendance adjusted.');
    }
    public function reject(Request $request, PermissionRequest $permissionRequest)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);
        $permissionRequest->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason'], 'approved_by' => auth()->id(), 'approved_at' => now()]);

        return back()->with('success','Permission rejected.');
    }
}
