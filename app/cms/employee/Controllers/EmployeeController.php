<?php

namespace App\cms\employee\Controllers;

use App\cms\employee\Models\Department;
use App\cms\employee\Models\Designation;
use App\cms\employee\Models\Employee;
use App\cms\employee\Requests\EmployeeRequest;
use App\cms\leave\Models\LeaveType;
use App\cms\shift\Models\Shift;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = Employee::with(['user','department','designation','shift'])
            ->when($request->search, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name','like',"%$s%")->orWhere('email','like',"%$s%"))->orWhere('employee_code','like',"%$s%"))
            ->when($request->department_id, fn ($q, $id) => $q->where('department_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate(12)->withQueryString();
        return view('cms.employee.index', ['employees' => $employees, 'departments' => Department::all()]);
    }

    public function create()
    {
        return $this->form(new Employee());
    }

    public function store(EmployeeRequest $request)
    {
        $data = $request->validated();
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
        $employee = Employee::create($data + ['user_id' => $user->id]);
        $user->syncRoles($request->input('roles', []));
        return redirect()->route('employees.show', $employee)->with('success', 'Employee created.');
    }

    public function show(Employee $employee)
    {
        $employee->load(['user','department','designation','shift','attendances' => fn ($q) => $q->whereMonth('date', now()->month)]);
        $leaveBalances = LeaveType::all()->map(function ($type) use ($employee) {
            $used = $employee->leaveRequests()->where('leave_type_id', $type->id)->where('status','approved')->whereYear('from_date', now()->year)->sum('total_days');
            return ['type' => $type->name, 'allowed' => $type->days_allowed_per_year, 'used' => $used, 'balance' => $type->days_allowed_per_year - $used];
        });
        return view('cms.employee.show', compact('employee','leaveBalances'));
    }

    public function edit(Employee $employee)
    {
        return $this->form($employee);
    }

    public function update(EmployeeRequest $request, Employee $employee)
    {
        $data = $request->validated();
        $employee->user->update(['name' => $data['name'], 'email' => $data['email']] + ($data['password'] ? ['password' => Hash::make($data['password'])] : []));
        $employee->update($data);
        $employee->user->syncRoles($request->input('roles', []));
        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee)
    {
        $employee->update(['status' => 'inactive']);
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Employee deactivated.');
    }

    private function form(Employee $employee)
    {
        return view('cms.employee.form', [
            'employee' => $employee->loadMissing('user'),
            'departments' => Department::all(),
            'designations' => Designation::all(),
            'shifts' => Shift::all(),
            'roles' => Role::all(),
        ]);
    }
}