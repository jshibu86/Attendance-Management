<?php

namespace App\cms\leave\Controllers;

use App\cms\attendance\Models\Attendance;
use App\cms\employee\Models\Employee;
use App\cms\leave\Models\LeaveRequest;
use App\cms\leave\Models\LeaveType;
use App\cms\leave\Requests\LeaveRequestRequest;
use App\cms\leave\Requests\LeaveTypeRequest;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $requests = LeaveRequest::with(['employee.user','leaveType'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(12)->withQueryString();
        return view('cms.leave.index', ['requests' => $requests]);
    }

    public function create() { return view('cms.leave.form', ['requestModel' => new LeaveRequest(), 'employees' => Employee::with('user')->get(), 'types' => LeaveType::all()]); }
    public function show(LeaveRequest $leaveRequest)
    {
        $leaveRequest->load(['employee.user', 'employee.department', 'leaveType', 'approver']);

        return view('cms.leave.show', compact('leaveRequest'));
    }
    public function store(LeaveRequestRequest $request)
    {
        $data = $request->validated();
        $data['total_days'] = Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) + 1;
        if ($request->hasFile('document')) $data['document_path'] = $request->file('document')->store('leave-documents');
        LeaveRequest::create($data + ['status' => 'pending']);
        return redirect()->route('leave.index')->with('success','Leave request submitted.');
    }

    public function approve(LeaveRequest $leaveRequest)
    {
        $leaveRequest->update(['status' => 'approved', 'rejection_reason' => null, 'approved_by' => auth()->id(), 'approved_at' => now()]);
        for ($date = $leaveRequest->from_date->copy(); $date->lte($leaveRequest->to_date); $date->addDay()) {
            Attendance::updateOrCreate(['employee_id' => $leaveRequest->employee_id, 'date' => $date->toDateString()], ['status' => 'on_leave', 'source' => 'manual', 'remarks' => 'Approved leave']);
        }
        return back()->with('success','Leave approved and attendance updated.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);
        $leaveRequest->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason'], 'approved_by' => auth()->id(), 'approved_at' => now()]);

        return back()->with('success','Leave rejected.');
    }
    public function types() { return view('cms.leave.types', ['types' => LeaveType::paginate(10), 'type' => new LeaveType()]); }
    public function storeType(LeaveTypeRequest $request) { LeaveType::create($request->validated() + ['is_paid' => $request->boolean('is_paid')]); return back()->with('success','Leave type saved.'); }
}
