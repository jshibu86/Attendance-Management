<?php

namespace App\cms\dashboard\Controllers;

use App\cms\attendance\Models\Attendance;
use App\cms\employee\Models\Department;
use App\cms\employee\Models\Employee;
use App\cms\leave\Models\LeaveRequest;
use App\cms\leave\Models\LeaveType;
use App\cms\permission_request\Models\PermissionRequest;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        return view('cms.dashboard.index', [
            'totalEmployees' => Employee::where('status', 'active')->count(),
            'presentToday' => Attendance::whereDate('date', $today)->whereIn('status', ['present','late'])->count(),
            'absentToday' => Attendance::whereDate('date', $today)->where('status', 'absent')->count(),
            'onLeaveToday' => Attendance::whereDate('date', $today)->where('status', 'on_leave')->count(),
            'pendingRequests' => LeaveRequest::where('status','pending')->count() + PermissionRequest::where('status','pending')->count(),
        ]);
    }

    public function chartData(Request $request)
    {
        $month = Carbon::parse($request->get('month', now()->format('Y-m')) . '-01');
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $overview = Attendance::whereBetween('date', [$start, $end])
            ->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate','status');

        $days = collect(range(1, $end->day))->map(function ($day) use ($month) {
            $date = $month->copy()->day($day)->toDateString();
            $total = Attendance::whereDate('date', $date)->count();
            $present = Attendance::whereDate('date', $date)->whereIn('status', ['present','late'])->count();
            return ['x' => $date, 'y' => $total ? round(($present / $total) * 100, 2) : 0];
        });

        $late = Employee::query()
            ->with('user')
            ->withCount(['attendances as late_count' => fn ($q) => $q->whereBetween('date', [$start, $end])->where('status','late')])
            ->orderByDesc('late_count')->limit(10)->get()
            ->map(fn ($employee) => ['x' => $employee->user->name, 'y' => $employee->late_count]);

        $departments = Department::with('employees')->get()->map(function ($department) use ($start, $end) {
            $ids = $department->employees->pluck('id');
            $total = Attendance::whereIn('employee_id', $ids)->whereBetween('date', [$start, $end])->count();
            $present = Attendance::whereIn('employee_id', $ids)->whereBetween('date', [$start, $end])->whereIn('status', ['present','late'])->count();
            $late = Attendance::whereIn('employee_id', $ids)->whereBetween('date', [$start, $end])->where('status', 'late')->count();
            $absent = Attendance::whereIn('employee_id', $ids)->whereBetween('date', [$start, $end])->where('status', 'absent')->count();
            return ['department' => $department->name, 'present' => $total ? round($present / $total * 100, 2) : 0, 'late' => $late, 'absent' => $absent];
        });

        $leaveUsage = LeaveType::query()->withSum(['leaveRequests as days' => fn ($q) => $q->where('status','approved')->whereBetween('from_date', [$start, $end])], 'total_days')->get()
            ->map(fn ($type) => ['x' => $type->name, 'y' => (float) ($type->days ?? 0)]);

        return response()->json([
            'overview' => ['labels' => ['present','absent','late','on_leave'], 'series' => [+$overview->get('present'), +$overview->get('absent'), +$overview->get('late'), +$overview->get('on_leave')]],
            'trend' => $days,
            'late' => $late,
            'departments' => $departments,
            'leaveUsage' => $leaveUsage,
        ]);
    }
}