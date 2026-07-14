<?php

namespace App\cms\attendance\Controllers;

use App\cms\attendance\Models\Attendance;
use App\cms\attendance\Requests\AttendanceRequest;
use App\cms\employee\Models\Department;
use App\cms\employee\Models\Employee;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->get('date', now()->toDateString());
        $employees = Employee::with(['user','department','shift','attendances' => fn ($q) => $q->whereDate('date', $date)])
            ->where('status','active')->when($request->department_id, fn ($q, $id) => $q->where('department_id', $id))
            ->orderBy('employee_code')->paginate(25)->withQueryString();
        return view('cms.attendance.index', ['employees' => $employees, 'date' => $date, 'departments' => Department::all()]);
    }

    public function store(AttendanceRequest $request)
    {
        foreach ($request->validated('attendance') as $employeeId => $row) {
            $employee = Employee::with(['shift','department.shift'])->findOrFail($employeeId);
            $computed = $this->calculate($employee, $request->date, $row['check_in'] ?? null, $row['check_out'] ?? null);
            Attendance::updateOrCreate(['employee_id' => $employeeId, 'date' => $request->date], $computed + ['source' => 'manual', 'remarks' => $row['remarks'] ?? null]);
        }
        return back()->with('success','Attendance saved.');
    }

    public function history(Request $request)
    {
        $fromDate = $request->get('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->get('to_date', now()->toDateString());

        $attendances = Attendance::with(['employee.user', 'employee.department'])
            ->whereBetween('date', [$fromDate, $toDate])
            ->when($request->employee_id, fn ($query, $employeeId) => $query->where('employee_id', $employeeId))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->department_id, fn ($query, $departmentId) => $query->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('department_id', $departmentId)))
            ->latest('date')
            ->paginate(25)
            ->withQueryString();

        return view('cms.attendance.history', [
            'attendances' => $attendances,
            'employees' => Employee::with('user')->orderBy('employee_code')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function monthly(Request $request, Employee $employee = null)
    {
        $employee = $employee ?: Employee::with('user')->firstOrFail();
        $month = Carbon::parse($request->get('month', now()->format('Y-m')) . '-01');
        $records = $employee->attendances()->whereBetween('date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->get()->keyBy(fn ($a) => $a->date->format('Y-m-d'));
        return view('cms.attendance.monthly', compact('employee','month','records'));
    }

    private function calculate(Employee $employee, string $date, ?string $checkIn, ?string $checkOut): array
    {
        if (! $checkIn && ! $checkOut) return ['check_in' => null, 'check_out' => null, 'status' => 'absent', 'late_minutes' => 0, 'early_leave_minutes' => 0];
        $shift = $employee->effectiveShift();
        $late = 0; $early = 0; $status = 'present';
        if ($shift && $checkIn) {
            $allowed = Carbon::parse("$date {$shift->start_time}")->addMinutes($shift->grace_minutes);
            $actual = Carbon::parse("$date $checkIn");
            if ($actual->gt($allowed)) { $late = $allowed->diffInMinutes($actual); $status = 'late'; }
        }
        if ($shift && $checkOut) {
            $end = Carbon::parse("$date {$shift->end_time}");
            $actualOut = Carbon::parse("$date $checkOut");
            if ($actualOut->lt($end)) $early = $actualOut->diffInMinutes($end);
        }
        return ['check_in' => $checkIn, 'check_out' => $checkOut, 'status' => $status, 'late_minutes' => $late, 'early_leave_minutes' => $early];
    }
}
