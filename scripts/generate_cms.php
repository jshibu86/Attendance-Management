<?php

$base = dirname(__DIR__);

function put_file(string $path, string $contents): void
{
    global $base;
    $full = $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    if (! is_dir(dirname($full))) {
        mkdir(dirname($full), 0777, true);
    }
    file_put_contents($full, $contents);
}

$files = [
'app/Models/User.php' => <<<'PHP'
<?php

namespace App\Models;

use App\cms\employee\Models\Employee;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['email_verified_at' => 'datetime'];

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }
}
PHP,
'app/Http/Middleware/RoleOrPermission.php' => <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleOrPermission
{
    public function handle(Request $request, Closure $next, string $ability)
    {
        $user = $request->user();

        abort_unless($user && ($user->hasRole($ability) || $user->can($ability)), 403);

        return $next($request);
    }
}
PHP,
'app/cms/employee/Models/Department.php' => <<<'PHP'
<?php

namespace App\cms\employee\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'status', 'shift_id'];

    public function designations() { return $this->hasMany(Designation::class); }
    public function employees() { return $this->hasMany(Employee::class); }
    public function shift() { return $this->belongsTo(\App\cms\shift\Models\Shift::class); }
}
PHP,
'app/cms/employee/Models/Designation.php' => <<<'PHP'
<?php

namespace App\cms\employee\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Designation extends Model
{
    use SoftDeletes;

    protected $fillable = ['department_id', 'title'];

    public function department() { return $this->belongsTo(Department::class); }
    public function employees() { return $this->hasMany(Employee::class); }
}
PHP,
'app/cms/shift/Models/Shift.php' => <<<'PHP'
<?php

namespace App\cms\shift\Models;

use App\cms\employee\Models\Department;
use App\cms\employee\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'start_time', 'end_time', 'grace_minutes', 'working_days'];
    protected $casts = ['working_days' => 'array'];

    public function employees() { return $this->hasMany(Employee::class); }
    public function departments() { return $this->hasMany(Department::class); }
}
PHP,
'app/cms/employee/Models/Employee.php' => <<<'PHP'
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
PHP,
'app/cms/attendance/Models/Attendance.php' => <<<'PHP'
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
PHP,
'app/cms/leave/Models/LeaveType.php' => <<<'PHP'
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
PHP,
'app/cms/leave/Models/LeaveRequest.php' => <<<'PHP'
<?php

namespace App\cms\leave\Models;

use App\cms\employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use SoftDeletes;

    protected $fillable = ['employee_id','leave_type_id','from_date','to_date','total_days','reason','status','approved_by','approved_at','document_path'];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'approved_at' => 'datetime'];

    public function employee() { return $this->belongsTo(Employee::class); }
    public function leaveType() { return $this->belongsTo(LeaveType::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
PHP,
'app/cms/permission_request/Models/PermissionRequest.php' => <<<'PHP'
<?php

namespace App\cms\permission_request\Models;

use App\cms\employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PermissionRequest extends Model
{
    use SoftDeletes;

    protected $fillable = ['employee_id','date','from_time','to_time','reason','status','approved_by','approved_at'];
    protected $casts = ['date' => 'date', 'approved_at' => 'datetime'];

    public function employee() { return $this->belongsTo(Employee::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
PHP,
'app/cms/employee/Models/Holiday.php' => <<<'PHP'
<?php

namespace App\cms\employee\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['name', 'date'];
    protected $casts = ['date' => 'date'];
}
PHP,
'app/cms/employee/Requests/EmployeeRequest.php' => <<<'PHP'
<?php

namespace App\cms\employee\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('employees.create') || $this->user()?->can('employees.edit'); }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $userId = optional($employee)->user_id;
        return [
            'name' => ['required','string','max:255'],
            'email' => ['required','email','max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8'],
            'employee_code' => ['required','max:50', Rule::unique('employees','employee_code')->ignore(optional($employee)->id)],
            'department_id' => ['required','exists:departments,id'],
            'designation_id' => ['required','exists:designations,id'],
            'shift_id' => ['nullable','exists:shifts,id'],
            'phone' => ['nullable','max:30'],
            'joining_date' => ['required','date'],
            'status' => ['required', Rule::in(['active','inactive','terminated'])],
            'roles' => ['array'],
        ];
    }
}
PHP,
'app/cms/shift/Requests/ShiftRequest.php' => <<<'PHP'
<?php

namespace App\cms\shift\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('shifts.manage'); }
    public function rules(): array
    {
        return [
            'name' => ['required','max:100'],
            'start_time' => ['required','date_format:H:i'],
            'end_time' => ['required','date_format:H:i'],
            'grace_minutes' => ['required','integer','min:0','max:120'],
            'working_days' => ['required','array'],
        ];
    }
}
PHP,
'app/cms/attendance/Requests/AttendanceRequest.php' => <<<'PHP'
<?php

namespace App\cms\attendance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('attendance.mark'); }
    public function rules(): array
    {
        return [
            'date' => ['required','date'],
            'attendance' => ['required','array'],
            'attendance.*.check_in' => ['nullable','date_format:H:i'],
            'attendance.*.check_out' => ['nullable','date_format:H:i'],
            'attendance.*.remarks' => ['nullable','max:500'],
        ];
    }
}
PHP,
'app/cms/leave/Requests/LeaveTypeRequest.php' => <<<'PHP'
<?php

namespace App\cms\leave\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeaveTypeRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('leave.manage'); }
    public function rules(): array
    {
        return ['name' => ['required','max:100'], 'days_allowed_per_year' => ['required','integer','min:0'], 'is_paid' => ['nullable','boolean']];
    }
}
PHP,
'app/cms/leave/Requests/LeaveRequestRequest.php' => <<<'PHP'
<?php

namespace App\cms\leave\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeaveRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('leave.request') || $this->user()?->can('leave.manage'); }
    public function rules(): array
    {
        return [
            'employee_id' => ['required','exists:employees,id'],
            'leave_type_id' => ['required','exists:leave_types,id'],
            'from_date' => ['required','date'],
            'to_date' => ['required','date','after_or_equal:from_date'],
            'reason' => ['required','max:1000'],
            'document' => ['nullable','file','max:4096'],
        ];
    }
}
PHP,
'app/cms/permission_request/Requests/PermissionRequestRequest.php' => <<<'PHP'
<?php

namespace App\cms\permission_request\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PermissionRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('permission.request') || $this->user()?->can('permission.manage'); }
    public function rules(): array
    {
        return [
            'employee_id' => ['required','exists:employees,id'],
            'date' => ['required','date'],
            'from_time' => ['required','date_format:H:i'],
            'to_time' => ['required','date_format:H:i','after:from_time'],
            'reason' => ['required','max:1000'],
        ];
    }
}
PHP,
'app/cms/role_permission/Requests/RoleRequest.php' => <<<'PHP'
<?php

namespace App\cms\role_permission\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoleRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('roles.manage'); }
    public function rules(): array { return ['name' => ['required','max:100'], 'permissions' => ['array']]; }
}
PHP,
];

$controllers = [
'app/cms/dashboard/Controllers/DashboardController.php' => <<<'PHP'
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
PHP,
'app/cms/employee/Controllers/EmployeeController.php' => <<<'PHP'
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
PHP,
'app/cms/shift/Controllers/ShiftController.php' => <<<'PHP'
<?php

namespace App\cms\shift\Controllers;

use App\cms\shift\Models\Shift;
use App\cms\shift\Requests\ShiftRequest;
use App\Http\Controllers\Controller;

class ShiftController extends Controller
{
    public function index() { return view('cms.shift.index', ['shifts' => Shift::latest()->paginate(10)]); }
    public function create() { return view('cms.shift.form', ['shift' => new Shift()]); }
    public function store(ShiftRequest $request) { Shift::create($request->validated()); return redirect()->route('shifts.index')->with('success','Shift created.'); }
    public function edit(Shift $shift) { return view('cms.shift.form', compact('shift')); }
    public function update(ShiftRequest $request, Shift $shift) { $shift->update($request->validated()); return redirect()->route('shifts.index')->with('success','Shift updated.'); }
    public function destroy(Shift $shift) { $shift->delete(); return back()->with('success','Shift removed.'); }
}
PHP,
'app/cms/attendance/Controllers/AttendanceController.php' => <<<'PHP'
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
PHP,
'app/cms/leave/Controllers/LeaveController.php' => <<<'PHP'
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
        $leaveRequest->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        for ($date = $leaveRequest->from_date->copy(); $date->lte($leaveRequest->to_date); $date->addDay()) {
            Attendance::updateOrCreate(['employee_id' => $leaveRequest->employee_id, 'date' => $date->toDateString()], ['status' => 'on_leave', 'source' => 'manual', 'remarks' => 'Approved leave']);
        }
        return back()->with('success','Leave approved and attendance updated.');
    }

    public function reject(LeaveRequest $leaveRequest) { $leaveRequest->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]); return back()->with('success','Leave rejected.'); }
    public function types() { return view('cms.leave.types', ['types' => LeaveType::paginate(10), 'type' => new LeaveType()]); }
    public function storeType(LeaveTypeRequest $request) { LeaveType::create($request->validated() + ['is_paid' => $request->boolean('is_paid')]); return back()->with('success','Leave type saved.'); }
}
PHP,
'app/cms/permission_request/Controllers/PermissionRequestController.php' => <<<'PHP'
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
        $permissionRequest->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        $attendance = Attendance::firstOrNew(['employee_id' => $permissionRequest->employee_id, 'date' => $permissionRequest->date->toDateString()]);
        $attendance->remarks = trim(($attendance->remarks ? $attendance->remarks.'; ' : '').'Approved short permission '.$permissionRequest->from_time.'-'.$permissionRequest->to_time);
        $attendance->late_minutes = 0;
        $attendance->early_leave_minutes = 0;
        $attendance->save();
        return back()->with('success','Permission approved and attendance adjusted.');
    }
    public function reject(PermissionRequest $permissionRequest) { $permissionRequest->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]); return back()->with('success','Permission rejected.'); }
}
PHP,
'app/cms/role_permission/Controllers/RolePermissionController.php' => <<<'PHP'
<?php

namespace App\cms\role_permission\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function index()
    {
        return view('cms.role_permission.index', ['roles' => Role::with('permissions')->paginate(10), 'permissions' => $this->groupedPermissions()]);
    }

    public function create() { return view('cms.role_permission.form', ['role' => new Role(), 'permissions' => $this->groupedPermissions()]); }
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:100', 'permissions' => 'array']);
        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->input('permissions', []));
        return redirect()->route('roles.index')->with('success','Role created.');
    }
    public function edit(Role $role) { return view('cms.role_permission.form', ['role' => $role, 'permissions' => $this->groupedPermissions()]); }
    public function update(Request $request, Role $role)
    {
        $request->validate(['name' => 'required|max:100', 'permissions' => 'array']);
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->input('permissions', []));
        return redirect()->route('roles.index')->with('success','Role updated.');
    }
    private function groupedPermissions() { return Permission::orderBy('name')->get()->groupBy(fn ($p) => str($p->name)->before('.')->toString()); }
}
PHP,
];

$files = array_merge($files, $controllers);

$migrations = [
'database/migrations/2026_07_14_181000_create_attendance_domain_tables.php' => <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->time('start_time'); $table->time('end_time'); $table->unsignedInteger('grace_minutes')->default(0); $table->json('working_days'); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('status')->default('active'); $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('designations', function (Blueprint $table) {
            $table->id(); $table->foreignId('department_id')->constrained()->cascadeOnDelete(); $table->string('title'); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('employee_code')->unique(); $table->foreignId('department_id')->constrained(); $table->foreignId('designation_id')->constrained(); $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); $table->string('phone')->nullable(); $table->date('joining_date'); $table->enum('status', ['active','inactive','terminated'])->default('active'); $table->string('profile_photo')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('attendances', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->date('date'); $table->time('check_in')->nullable(); $table->time('check_out')->nullable(); $table->enum('status', ['present','absent','late','half_day','on_leave'])->default('present'); $table->unsignedInteger('late_minutes')->default(0); $table->unsignedInteger('early_leave_minutes')->default(0); $table->enum('source', ['manual','biometric','web'])->default('manual'); $table->text('remarks')->nullable(); $table->timestamps(); $table->softDeletes(); $table->unique(['employee_id','date']);
        });
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->unsignedInteger('days_allowed_per_year')->default(0); $table->boolean('is_paid')->default(true); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->foreignId('leave_type_id')->constrained()->cascadeOnDelete(); $table->date('from_date'); $table->date('to_date'); $table->decimal('total_days', 5, 2); $table->text('reason'); $table->enum('status', ['pending','approved','rejected'])->default('pending'); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('approved_at')->nullable(); $table->string('document_path')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('permission_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->date('date'); $table->time('from_time'); $table->time('to_time'); $table->text('reason'); $table->enum('status', ['pending','approved','rejected'])->default('pending'); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('approved_at')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->date('date')->unique(); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('holidays'); Schema::dropIfExists('permission_requests'); Schema::dropIfExists('leave_requests'); Schema::dropIfExists('leave_types'); Schema::dropIfExists('attendances'); Schema::dropIfExists('employees'); Schema::dropIfExists('designations'); Schema::dropIfExists('departments'); Schema::dropIfExists('shifts');
    }
};
PHP,
];

$seeders = [
'database/seeders/DatabaseSeeder.php' => <<<'PHP'
<?php

namespace Database\Seeders;

use App\cms\attendance\Models\Attendance;
use App\cms\employee\Models\Department;
use App\cms\employee\Models\Designation;
use App\cms\employee\Models\Employee;
use App\cms\employee\Models\Holiday;
use App\cms\leave\Models\LeaveRequest;
use App\cms\leave\Models\LeaveType;
use App\cms\permission_request\Models\PermissionRequest;
use App\cms\shift\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $permissions = ['employees.view','employees.create','employees.edit','employees.delete','attendance.mark','attendance.export','leave.request','leave.approve','leave.manage','permission.request','permission.approve','permission.manage','reports.view','roles.manage','shifts.manage'];
        foreach ($permissions as $permission) Permission::firstOrCreate(['name' => $permission]);
        $super = Role::firstOrCreate(['name' => 'Super Admin']); $super->syncPermissions($permissions);
        $hr = Role::firstOrCreate(['name' => 'HR Manager']); $hr->syncPermissions(array_diff($permissions, ['roles.manage']));
        $head = Role::firstOrCreate(['name' => 'Department Head']); $head->syncPermissions(['employees.view','attendance.mark','leave.approve','permission.approve','reports.view']);
        $employeeRole = Role::firstOrCreate(['name' => 'Employee']); $employeeRole->syncPermissions(['leave.request','permission.request','reports.view']);

        $admin = User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Super Admin', 'password' => Hash::make('password')]);
        $admin->assignRole($super);

        $shifts = collect([
            Shift::firstOrCreate(['name' => 'General'], ['start_time' => '09:00', 'end_time' => '18:00', 'grace_minutes' => 10, 'working_days' => ['Monday','Tuesday','Wednesday','Thursday','Friday']]),
            Shift::firstOrCreate(['name' => 'Early'], ['start_time' => '07:30', 'end_time' => '16:30', 'grace_minutes' => 5, 'working_days' => ['Monday','Tuesday','Wednesday','Thursday','Friday']]),
            Shift::firstOrCreate(['name' => 'Support'], ['start_time' => '12:00', 'end_time' => '21:00', 'grace_minutes' => 15, 'working_days' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']]),
        ]);
        $departments = collect(['Engineering','Human Resources','Finance','Customer Success'])->map(fn ($name, $i) => Department::firstOrCreate(['name' => $name], ['status' => 'active', 'shift_id' => $shifts[$i % $shifts->count()]->id]));
        foreach ($departments as $department) {
            foreach (['Associate','Senior Executive','Manager'] as $title) Designation::firstOrCreate(['department_id' => $department->id, 'title' => $title]);
        }
        foreach ([['Casual',12,true],['Sick',10,true],['Earned',18,true],['Unpaid',365,false]] as $type) LeaveType::firstOrCreate(['name' => $type[0]], ['days_allowed_per_year' => $type[1], 'is_paid' => $type[2]]);
        Holiday::firstOrCreate(['date' => now()->startOfYear()->addMonths(1)->toDateString()], ['name' => 'Founders Day']);

        for ($i = 1; $i <= 20; $i++) {
            $department = $departments[($i - 1) % $departments->count()];
            $designation = $department->designations()->inRandomOrder()->first();
            $user = User::firstOrCreate(['email' => "employee{$i}@example.com"], ['name' => "Employee {$i}", 'password' => Hash::make('password')]);
            $user->syncRoles($i <= 2 ? ['HR Manager'] : ['Employee']);
            $employee = Employee::firstOrCreate(['employee_code' => sprintf('EMP%03d', $i)], [
                'user_id' => $user->id, 'department_id' => $department->id, 'designation_id' => $designation->id, 'shift_id' => $department->shift_id, 'phone' => '555-010'.($i % 10), 'joining_date' => now()->subMonths(rand(3, 30))->toDateString(), 'status' => 'active'
            ]);
            for ($day = now()->copy()->subMonths(2)->startOfDay(); $day->lte(now()); $day->addDay()) {
                if (in_array($day->format('l'), ['Saturday','Sunday'])) continue;
                $roll = rand(1, 100);
                $status = $roll <= 8 ? 'absent' : ($roll <= 25 ? 'late' : 'present');
                $late = $status === 'late' ? rand(5, 45) : 0;
                Attendance::updateOrCreate(['employee_id' => $employee->id, 'date' => $day->toDateString()], [
                    'check_in' => $status === 'absent' ? null : Carbon::parse($day->toDateString().' 09:00')->addMinutes($late)->format('H:i'),
                    'check_out' => $status === 'absent' ? null : Carbon::parse($day->toDateString().' 18:00')->subMinutes(rand(0, 20))->format('H:i'),
                    'status' => $status, 'late_minutes' => $late, 'early_leave_minutes' => rand(0, 1) ? rand(0, 20) : 0, 'source' => 'manual'
                ]);
            }
        }
        foreach (Employee::limit(8)->get() as $employee) {
            $type = LeaveType::inRandomOrder()->first();
            $from = now()->subDays(rand(1, 45));
            LeaveRequest::create(['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'from_date' => $from, 'to_date' => $from->copy()->addDay(), 'total_days' => 2, 'reason' => 'Seeded leave request', 'status' => rand(0,1) ? 'approved' : 'pending']);
            PermissionRequest::create(['employee_id' => $employee->id, 'date' => now()->subDays(rand(1, 20)), 'from_time' => '16:00', 'to_time' => '18:00', 'reason' => 'Personal appointment', 'status' => rand(0,1) ? 'approved' : 'pending']);
        }
    }
}
PHP,
];

$exports = [
'app/cms/Exports/DailyAttendanceExport.php' => <<<'PHP'
<?php

namespace App\cms\Exports;

use App\cms\attendance\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DailyAttendanceExport implements FromCollection, WithHeadings
{
    public function __construct(private string $date) {}
    public function collection() { return Attendance::with('employee.user','employee.department')->whereDate('date', $this->date)->get()->map(fn ($a) => [$a->date->format('Y-m-d'), $a->employee->employee_code, $a->employee->user->name, optional($a->employee->department)->name, $a->check_in, $a->check_out, $a->status, $a->late_minutes, $a->early_leave_minutes, $a->remarks]); }
    public function headings(): array { return ['Date','Code','Employee','Department','Check In','Check Out','Status','Late Minutes','Early Leave Minutes','Remarks']; }
}
PHP,
'app/cms/Exports/LeaveRequestsExport.php' => <<<'PHP'
<?php

namespace App\cms\Exports;

use App\cms\leave\Models\LeaveRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LeaveRequestsExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters = []) {}
    public function collection() { return LeaveRequest::with('employee.user','leaveType')->when($this->filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->get()->map(fn ($r) => [$r->employee->user->name, $r->leaveType->name, $r->from_date->format('Y-m-d'), $r->to_date->format('Y-m-d'), $r->total_days, $r->status, $r->reason]); }
    public function headings(): array { return ['Employee','Leave Type','From','To','Days','Status','Reason']; }
}
PHP,
'app/cms/Exports/PermissionRequestsExport.php' => <<<'PHP'
<?php

namespace App\cms\Exports;

use App\cms\permission_request\Models\PermissionRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PermissionRequestsExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters = []) {}
    public function collection() { return PermissionRequest::with('employee.user')->when($this->filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->get()->map(fn ($r) => [$r->employee->user->name, $r->date->format('Y-m-d'), $r->from_time, $r->to_time, $r->status, $r->reason]); }
    public function headings(): array { return ['Employee','Date','From','To','Status','Reason']; }
}
PHP,
];

$routesAndViews = [
'routes/web.php' => <<<'PHP'
<?php

use App\cms\attendance\Controllers\AttendanceController;
use App\cms\dashboard\Controllers\DashboardController;
use App\cms\employee\Controllers\EmployeeController;
use App\cms\Exports\DailyAttendanceExport;
use App\cms\Exports\LeaveRequestsExport;
use App\cms\Exports\PermissionRequestsExport;
use App\cms\leave\Controllers\LeaveController;
use App\cms\permission_request\Controllers\PermissionRequestController;
use App\cms\role_permission\Controllers\RolePermissionController;
use App\cms\shift\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::redirect('/', '/login');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('role_or_permission:reports.view')->name('dashboard');
    Route::get('/dashboard/charts', [DashboardController::class, 'chartData'])->middleware('role_or_permission:reports.view')->name('dashboard.charts');

    Route::resource('employees', EmployeeController::class)->middleware('role_or_permission:employees.view');
    Route::resource('shifts', ShiftController::class)->except('show')->middleware('role_or_permission:shifts.manage');
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('role_or_permission:attendance.mark')->name('attendance.index');
    Route::post('attendance', [AttendanceController::class, 'store'])->middleware('role_or_permission:attendance.mark')->name('attendance.store');
    Route::get('attendance/monthly/{employee?}', [AttendanceController::class, 'monthly'])->middleware('role_or_permission:reports.view')->name('attendance.monthly');

    Route::get('leave', [LeaveController::class, 'index'])->middleware('role_or_permission:leave.request')->name('leave.index');
    Route::get('leave/create', [LeaveController::class, 'create'])->middleware('role_or_permission:leave.request')->name('leave.create');
    Route::post('leave', [LeaveController::class, 'store'])->middleware('role_or_permission:leave.request')->name('leave.store');
    Route::post('leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->middleware('role_or_permission:leave.approve')->name('leave.approve');
    Route::post('leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->middleware('role_or_permission:leave.approve')->name('leave.reject');
    Route::get('leave-types', [LeaveController::class, 'types'])->middleware('role_or_permission:leave.manage')->name('leave-types.index');
    Route::post('leave-types', [LeaveController::class, 'storeType'])->middleware('role_or_permission:leave.manage')->name('leave-types.store');

    Route::resource('permission-requests', PermissionRequestController::class)->only(['index','create','store'])->middleware('role_or_permission:permission.request');
    Route::post('permission-requests/{permissionRequest}/approve', [PermissionRequestController::class, 'approve'])->middleware('role_or_permission:permission.approve')->name('permission-requests.approve');
    Route::post('permission-requests/{permissionRequest}/reject', [PermissionRequestController::class, 'reject'])->middleware('role_or_permission:permission.approve')->name('permission-requests.reject');

    Route::resource('roles', RolePermissionController::class)->except('show','destroy')->middleware('role_or_permission:roles.manage');
    Route::get('exports/daily-attendance', fn () => Excel::download(new DailyAttendanceExport(request('date', now()->toDateString())), 'daily-attendance.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.daily-attendance');
    Route::get('exports/leave', fn () => Excel::download(new LeaveRequestsExport(request()->all()), 'leave-requests.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.leave');
    Route::get('exports/permissions', fn () => Excel::download(new PermissionRequestsExport(request()->all()), 'permission-requests.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.permissions');
});

require __DIR__.'/auth.php';
PHP,
'resources/views/layouts/app.blade.php' => <<<'BLADE'
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Attendance CMS') }}</title>
    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
</head>
<body>
<div class="d-flex min-vh-100">
    @include('cms.partials.sidebar')
    <main class="flex-grow-1 bg-light">
        <nav class="navbar navbar-light bg-white border-bottom px-4">
            <span class="navbar-brand mb-0 h1">@yield('title', 'Dashboard')</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
        </nav>
        <div class="container-fluid py-4">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ mix('js/app.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>$('.select2').select2({width:'100%'});document.querySelectorAll('.confirm-form').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();Swal.fire({title:'Are you sure?',icon:'warning',showCancelButton:true}).then(r=>{if(r.isConfirmed)f.submit()})}))</script>
@stack('scripts')
</body>
</html>
BLADE,
'resources/views/layouts/guest.blade.php' => <<<'BLADE'
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Attendance CMS</title>
    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-bg">@yield('content')<script src="{{ mix('js/app.js') }}"></script></body>
</html>
BLADE,
'resources/views/cms/partials/sidebar.blade.php' => <<<'BLADE'
<aside class="sidebar text-white p-3">
    <div class="d-flex align-items-center gap-2 mb-4"><div class="brand-mark">A</div><strong>Attendance CMS</strong></div>
    <nav class="nav flex-column gap-1">
        @can('reports.view')<a class="nav-link" href="{{ route('dashboard') }}"><i class="bx bx-grid-alt"></i> Dashboard</a>@endcan
        @can('employees.view')<a class="nav-link" href="{{ route('employees.index') }}"><i class="bx bx-id-card"></i> Employees</a>@endcan
        @can('attendance.mark')<a class="nav-link" href="{{ route('attendance.index') }}"><i class="bx bx-calendar-check"></i> Attendance</a>@endcan
        @can('leave.request')<a class="nav-link" href="{{ route('leave.index') }}"><i class="bx bx-calendar-minus"></i> Leave</a>@endcan
        @can('permission.request')<a class="nav-link" href="{{ route('permission-requests.index') }}"><i class="bx bx-time-five"></i> Permissions</a>@endcan
        @can('shifts.manage')<a class="nav-link" href="{{ route('shifts.index') }}"><i class="bx bx-slider"></i> Shifts</a>@endcan
        @can('leave.manage')<a class="nav-link" href="{{ route('leave-types.index') }}"><i class="bx bx-list-ul"></i> Leave Types</a>@endcan
        @can('roles.manage')<a class="nav-link" href="{{ route('roles.index') }}"><i class="bx bx-lock-alt"></i> Roles</a>@endcan
    </nav>
</aside>
BLADE,
'resources/views/auth/login.blade.php' => <<<'BLADE'
<x-guest-layout>
<div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="login-card p-4 p-md-5">
        <div class="text-center mb-4"><div class="login-logo mx-auto">AC</div><h1 class="h4 mt-3 mb-1">Employee Attendance</h1><p class="text-muted mb-0">Sign in to manage attendance, leave, and permissions.</p></div>
        <x-auth-session-status class="mb-4" :status="session('status')" />
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
            <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
            <div class="d-flex justify-content-between align-items-center mb-4"><label class="form-check"><input class="form-check-input" type="checkbox" name="remember"> <span class="form-check-label">Remember me</span></label>@if(Route::has('password.request'))<a href="{{ route('password.request') }}">Forgot password?</a>@endif</div>
            <button class="btn btn-primary w-100 py-2"><i class="fas fa-sign-in-alt"></i> Sign in</button>
        </form>
    </div>
</div>
</x-guest-layout>
BLADE,
'resources/views/cms/dashboard/index.blade.php' => <<<'BLADE'
@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="row g-3 mb-4">
@foreach([['Total Employees',$totalEmployees,'bx-group'],['Present Today',$presentToday,'bx-check-circle'],['Absent Today',$absentToday,'bx-x-circle'],['On Leave',$onLeaveToday,'bx-calendar-minus'],['Pending Requests',$pendingRequests,'bx-hourglass']] as $card)
<div class="col-md"><div class="metric"><i class="bx {{ $card[2] }}"></i><span>{{ $card[0] }}</span><strong>{{ $card[1] }}</strong></div></div>
@endforeach
</div>
<div class="row g-4">
<div class="col-lg-4"><div class="panel"><h2>Attendance Overview</h2><div id="overview"></div></div></div>
<div class="col-lg-8"><div class="panel"><h2>Monthly Trend</h2><div id="trend"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Late Arrivals</h2><div id="late"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Department Comparison</h2><div id="departments"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Leave Usage</h2><div id="leaveUsage"></div></div></div>
</div>
@endsection
@push('scripts')
<script>
fetch('{{ route('dashboard.charts') }}').then(r=>r.json()).then(data=>{
new ApexCharts(document.querySelector('#overview'),{chart:{type:'donut'},series:data.overview.series,labels:data.overview.labels}).render();
new ApexCharts(document.querySelector('#trend'),{chart:{type:'line'},series:[{name:'Present %',data:data.trend}],xaxis:{type:'datetime'},yaxis:{max:100}}).render();
new ApexCharts(document.querySelector('#late'),{chart:{type:'bar'},series:[{name:'Late count',data:data.late}]}).render();
new ApexCharts(document.querySelector('#departments'),{chart:{type:'bar',stacked:true},series:[{name:'Present %',data:data.departments.map(d=>d.present)},{name:'Late',data:data.departments.map(d=>d.late)},{name:'Absent',data:data.departments.map(d=>d.absent)}],xaxis:{categories:data.departments.map(d=>d.department)}}).render();
new ApexCharts(document.querySelector('#leaveUsage'),{chart:{type:'pie'},series:data.leaveUsage.map(x=>x.y),labels:data.leaveUsage.map(x=>x.x)}).render();
});
</script>
@endpush
BLADE,
];

$moreViews = [
'resources/views/cms/employee/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Employees') @section('content')
<form class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search employees"></div><div class="col-md-3"><select class="form-select" name="department_id"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id')==$department->id)>{{ $department->name }}</option>@endforeach</select></div><div class="col-md-3"><select class="form-select" name="status"><option value="">Any status</option>@foreach(['active','inactive','terminated'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div></form>
@can('employees.create')<a class="btn btn-primary mb-3" href="{{ route('employees.create') }}"><i class="fas fa-plus"></i> Employee</a>@endcan
<div class="panel"><table class="table align-middle"><thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Shift</th><th>Status</th><th></th></tr></thead><tbody>@foreach($employees as $employee)<tr><td>{{ $employee->employee_code }}</td><td>{{ $employee->user->name }}<br><small class="text-muted">{{ $employee->user->email }}</small></td><td>{{ $employee->department->name }}</td><td>{{ optional($employee->shift)->name }}</td><td><span class="badge bg-success">{{ $employee->status }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('employees.show',$employee) }}">View</a> <a class="btn btn-sm btn-outline-secondary" href="{{ route('employees.edit',$employee) }}">Edit</a></td></tr>@endforeach</tbody></table>{{ $employees->links() }}</div>
@endsection
BLADE,
'resources/views/cms/employee/form.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title', $employee->exists ? 'Edit Employee' : 'Create Employee') @section('content')
<form method="post" action="{{ $employee->exists ? route('employees.update',$employee) : route('employees.store') }}" class="panel row g-3">@csrf @if($employee->exists) @method('put') @endif
<div class="col-md-4"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name', optional($employee->user)->name) }}">@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
<div class="col-md-4"><label class="form-label">Email</label><input class="form-control" name="email" value="{{ old('email', optional($employee->user)->email) }}">@error('email')<small class="text-danger">{{ $message }}</small>@enderror</div>
<div class="col-md-4"><label class="form-label">Password</label><input class="form-control" type="password" name="password"></div>
<div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="employee_code" value="{{ old('employee_code',$employee->employee_code) }}"></div>
<div class="col-md-3"><label class="form-label">Department</label><select class="form-select select2" name="department_id">@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id',$employee->department_id)==$d->id)>{{ $d->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Designation</label><select class="form-select select2" name="designation_id">@foreach($designations as $d)<option value="{{ $d->id }}" @selected(old('designation_id',$employee->designation_id)==$d->id)>{{ $d->title }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Shift</label><select class="form-select select2" name="shift_id"><option value="">Department default</option>@foreach($shifts as $s)<option value="{{ $s->id }}" @selected(old('shift_id',$employee->shift_id)==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="{{ old('phone',$employee->phone) }}"></div><div class="col-md-3"><label class="form-label">Joining date</label><input class="form-control" type="date" name="joining_date" value="{{ old('joining_date', optional($employee->joining_date)->format('Y-m-d')) }}"></div><div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status">@foreach(['active','inactive','terminated'] as $status)<option @selected(old('status',$employee->status ?: 'active')===$status)>{{ $status }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Roles</label><select class="form-select select2" name="roles[]" multiple>@foreach($roles as $role)<option value="{{ $role->name }}" @selected($employee->user && $employee->user->hasRole($role->name))>{{ $role->name }}</option>@endforeach</select></div>
<div class="col-12"><button class="btn btn-primary">Save employee</button></div></form>
@endsection
BLADE,
'resources/views/cms/employee/show.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Employee Profile') @section('content')
<div class="row g-4"><div class="col-lg-4"><div class="panel"><h2>{{ $employee->user->name }}</h2><p class="text-muted">{{ $employee->employee_code }} · {{ $employee->department->name }}</p><p><strong>Designation:</strong> {{ $employee->designation->title }}</p><p><strong>Shift:</strong> {{ optional($employee->effectiveShift())->name }}</p><p><strong>Status:</strong> {{ $employee->status }}</p></div></div><div class="col-lg-8"><div class="panel"><h2>Leave Balance</h2><table class="table"><tr><th>Type</th><th>Allowed</th><th>Used</th><th>Balance</th></tr>@foreach($leaveBalances as $balance)<tr><td>{{ $balance['type'] }}</td><td>{{ $balance['allowed'] }}</td><td>{{ $balance['used'] }}</td><td>{{ $balance['balance'] }}</td></tr>@endforeach</table></div></div></div>
@endsection
BLADE,
'resources/views/cms/shift/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Shifts') @section('content') <a class="btn btn-primary mb-3" href="{{ route('shifts.create') }}">New Shift</a><div class="panel"><table class="table"><tr><th>Name</th><th>Time</th><th>Grace</th><th></th></tr>@foreach($shifts as $shift)<tr><td>{{ $shift->name }}</td><td>{{ $shift->start_time }} - {{ $shift->end_time }}</td><td>{{ $shift->grace_minutes }} mins</td><td><a class="btn btn-sm btn-outline-secondary" href="{{ route('shifts.edit',$shift) }}">Edit</a></td></tr>@endforeach</table>{{ $shifts->links() }}</div>@endsection
BLADE,
'resources/views/cms/shift/form.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title',$shift->exists?'Edit Shift':'Create Shift') @section('content')<form class="panel row g-3" method="post" action="{{ $shift->exists ? route('shifts.update',$shift) : route('shifts.store') }}">@csrf @if($shift->exists)@method('put')@endif <div class="col-md-3"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name',$shift->name) }}"></div><div class="col-md-2"><label class="form-label">Start</label><input class="form-control" type="time" name="start_time" value="{{ old('start_time',$shift->start_time) }}"></div><div class="col-md-2"><label class="form-label">End</label><input class="form-control" type="time" name="end_time" value="{{ old('end_time',$shift->end_time) }}"></div><div class="col-md-2"><label class="form-label">Grace</label><input class="form-control" type="number" name="grace_minutes" value="{{ old('grace_minutes',$shift->grace_minutes ?? 10) }}"></div><div class="col-md-3"><label class="form-label">Working days</label><select class="form-select select2" name="working_days[]" multiple>@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)<option @selected(in_array($day, old('working_days',$shift->working_days ?? [])))>{{ $day }}</option>@endforeach</select></div><div class="col-12"><button class="btn btn-primary">Save</button></div></form>@endsection
BLADE,
'resources/views/cms/attendance/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Daily Attendance') @section('content')
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" type="date" name="date" value="{{ $date }}"></div><div class="col-md-3"><select class="form-select" name="department_id"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id')==$department->id)>{{ $department->name }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary">Load</button></div><div class="col-md-4 text-end"><a class="btn btn-outline-success export-link" href="{{ route('exports.daily-attendance',['date'=>$date]) }}">Export Excel</a></div></form>
<form method="post" action="{{ route('attendance.store') }}" class="panel">@csrf<input type="hidden" name="date" value="{{ $date }}"><table class="table align-middle"><tr><th>Employee</th><th>Check in</th><th>Check out</th><th>Remarks</th></tr>@foreach($employees as $employee)@php($a=$employee->attendances->first())<tr><td>{{ $employee->employee_code }} · {{ $employee->user->name }}</td><td><input class="form-control" type="time" name="attendance[{{ $employee->id }}][check_in]" value="{{ optional($a)->check_in }}"></td><td><input class="form-control" type="time" name="attendance[{{ $employee->id }}][check_out]" value="{{ optional($a)->check_out }}"></td><td><input class="form-control" name="attendance[{{ $employee->id }}][remarks]" value="{{ optional($a)->remarks }}"></td></tr>@endforeach</table><button class="btn btn-primary">Save attendance</button>{{ $employees->links() }}</form>
@endsection
BLADE,
'resources/views/cms/attendance/monthly.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Monthly Sheet') @section('content')<div class="panel"><h2>{{ $employee->user->name }} · {{ $month->format('F Y') }}</h2><div class="calendar-grid">@for($day=1;$day<=$month->daysInMonth;$day++)@php($date=$month->copy()->day($day)->format('Y-m-d'))@php($record=$records->get($date))<div class="day-cell status-{{ optional($record)->status ?: 'empty' }}"><strong>{{ $day }}</strong><span>{{ optional($record)->status ?: '-' }}</span></div>@endfor</div></div>@endsection
BLADE,
'resources/views/cms/leave/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Leave Requests') @section('content')<a class="btn btn-primary mb-3" href="{{ route('leave.create') }}">New Leave</a> <a class="btn btn-outline-success mb-3 export-link" href="{{ route('exports.leave', request()->all()) }}">Export</a><div class="panel"><table class="table"><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Status</th><th></th></tr>@foreach($requests as $request)<tr><td>{{ $request->employee->user->name }}</td><td>{{ $request->leaveType->name }}</td><td>{{ $request->from_date->format('Y-m-d') }} to {{ $request->to_date->format('Y-m-d') }}</td><td>{{ $request->status }}</td><td>@if($request->status==='pending')<form class="d-inline" method="post" action="{{ route('leave.approve',$request) }}">@csrf<button class="btn btn-sm btn-success">Approve</button></form> <form class="d-inline" method="post" action="{{ route('leave.reject',$request) }}">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>@endif</td></tr>@endforeach</table>{{ $requests->links() }}</div>@endsection
BLADE,
'resources/views/cms/leave/form.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Request Leave') @section('content')<form class="panel row g-3" method="post" action="{{ route('leave.store') }}" enctype="multipart/form-data">@csrf<div class="col-md-4"><label class="form-label">Employee</label><select class="form-select select2" name="employee_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->user->name }}</option>@endforeach</select></div><div class="col-md-3"><label class="form-label">Type</label><select class="form-select" name="leave_type_id">@foreach($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">From</label><input class="form-control" type="date" name="from_date"></div><div class="col-md-2"><label class="form-label">To</label><input class="form-control" type="date" name="to_date"></div><div class="col-md-12"><label class="form-label">Reason</label><textarea class="form-control" name="reason"></textarea></div><div class="col-md-4"><label class="form-label">Document</label><input class="form-control" type="file" name="document"></div><div class="col-12"><button class="btn btn-primary">Submit</button></div></form>@endsection
BLADE,
'resources/views/cms/leave/types.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Leave Types') @section('content')<form class="panel row g-3 mb-3" method="post" action="{{ route('leave-types.store') }}">@csrf<div class="col-md-4"><input class="form-control" name="name" placeholder="Name"></div><div class="col-md-3"><input class="form-control" name="days_allowed_per_year" type="number" placeholder="Days per year"></div><div class="col-md-2 form-check mt-2"><input class="form-check-input" type="checkbox" name="is_paid" value="1" checked> Paid</div><div class="col-md-3"><button class="btn btn-primary">Add</button></div></form><div class="panel"><table class="table"><tr><th>Name</th><th>Allowance</th><th>Paid</th></tr>@foreach($types as $type)<tr><td>{{ $type->name }}</td><td>{{ $type->days_allowed_per_year }}</td><td>{{ $type->is_paid ? 'Yes' : 'No' }}</td></tr>@endforeach</table></div>@endsection
BLADE,
'resources/views/cms/permission_request/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Permission Requests') @section('content')<a class="btn btn-primary mb-3" href="{{ route('permission-requests.create') }}">New Permission</a> <a class="btn btn-outline-success mb-3 export-link" href="{{ route('exports.permissions', request()->all()) }}">Export</a><div class="panel"><table class="table"><tr><th>Employee</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>@foreach($requests as $request)<tr><td>{{ $request->employee->user->name }}</td><td>{{ $request->date->format('Y-m-d') }}</td><td>{{ $request->from_time }} - {{ $request->to_time }}</td><td>{{ $request->status }}</td><td>@if($request->status==='pending')<form class="d-inline" method="post" action="{{ route('permission-requests.approve',$request) }}">@csrf<button class="btn btn-sm btn-success">Approve</button></form> <form class="d-inline" method="post" action="{{ route('permission-requests.reject',$request) }}">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>@endif</td></tr>@endforeach</table>{{ $requests->links() }}</div>@endsection
BLADE,
'resources/views/cms/permission_request/form.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Request Short Permission') @section('content')<form class="panel row g-3" method="post" action="{{ route('permission-requests.store') }}">@csrf<div class="col-md-4"><label class="form-label">Employee</label><select class="form-select select2" name="employee_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->user->name }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">Date</label><input class="form-control" type="date" name="date"></div><div class="col-md-2"><label class="form-label">From</label><input class="form-control" type="time" name="from_time"></div><div class="col-md-2"><label class="form-label">To</label><input class="form-control" type="time" name="to_time"></div><div class="col-12"><label class="form-label">Reason</label><textarea class="form-control" name="reason"></textarea></div><div class="col-12"><button class="btn btn-primary">Submit</button></div></form>@endsection
BLADE,
'resources/views/cms/role_permission/index.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title','Roles & Permissions') @section('content')<a class="btn btn-primary mb-3" href="{{ route('roles.create') }}">New Role</a><div class="panel"><table class="table"><tr><th>Role</th><th>Permissions</th><th></th></tr>@foreach($roles as $role)<tr><td>{{ $role->name }}</td><td>{{ $role->permissions->pluck('name')->join(', ') }}</td><td><a class="btn btn-sm btn-outline-secondary" href="{{ route('roles.edit',$role) }}">Edit</a></td></tr>@endforeach</table>{{ $roles->links() }}</div>@endsection
BLADE,
'resources/views/cms/role_permission/form.blade.php' => <<<'BLADE'
@extends('layouts.app') @section('title',$role->exists?'Edit Role':'Create Role') @section('content')<form class="panel" method="post" action="{{ $role->exists ? route('roles.update',$role) : route('roles.store') }}">@csrf @if($role->exists)@method('put')@endif<div class="mb-3"><label class="form-label">Role name</label><input class="form-control" name="name" value="{{ old('name',$role->name) }}"></div><div class="row">@foreach($permissions as $module => $items)<div class="col-md-4 mb-3"><h2 class="h6 text-uppercase">{{ $module }}</h2>@foreach($items as $permission)<label class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->exists && $role->hasPermissionTo($permission->name))> {{ $permission->name }}</label>@endforeach</div>@endforeach</div><button class="btn btn-primary">Save role</button></form>@endsection
BLADE,
];

$assets = [
'webpack.mix.js' => <<<'JS'
const mix = require('laravel-mix');

mix.js('resources/js/app.js', 'public/js')
   .sass('resources/sass/app.scss', 'public/css');
JS,
'resources/js/app.js' => <<<'JS'
import './bootstrap';
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

document.addEventListener('click', event => {
    const link = event.target.closest('.export-link');
    if (link && window.Swal) {
        Swal.fire({toast: true, position: 'top-end', timer: 1600, showConfirmButton: false, icon: 'info', title: 'Generating export...'});
    }
});
JS,
'resources/sass/app.scss' => <<<'SCSS'
@import "~bootstrap/scss/bootstrap";

body { color: #1f2937; background: #f4f6f8; }
.sidebar { width: 260px; background: #17324d; flex: 0 0 260px; }
.sidebar .nav-link { color: rgba(255,255,255,.78); border-radius: 6px; padding: .7rem .8rem; }
.sidebar .nav-link:hover { background: rgba(255,255,255,.1); color: #fff; }
.brand-mark, .login-logo { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 8px; background: #2aa876; color: #fff; font-weight: 800; }
.auth-bg { min-height: 100vh; background: linear-gradient(135deg,#eef4f1,#f7f9fb); }
.login-card { width: min(460px, 92vw); background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 24px 60px rgba(23,50,77,.14); }
.login-logo { width: 64px; height: 64px; font-size: 1.3rem; }
.panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 1.15rem; box-shadow: 0 1px 2px rgba(16,24,40,.04); }
.panel h2 { font-size: 1rem; margin-bottom: 1rem; }
.metric { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 1rem; display: grid; gap: .2rem; min-height: 112px; }
.metric i { font-size: 1.5rem; color: #2aa876; }
.metric span { color: #667085; font-size: .86rem; }
.metric strong { font-size: 1.8rem; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, minmax(80px, 1fr)); gap: .5rem; }
.day-cell { border: 1px solid #e5e7eb; border-radius: 8px; padding: .75rem; min-height: 82px; display: flex; flex-direction: column; justify-content: space-between; }
.status-present { background: #ecfdf3; } .status-late { background: #fff7e6; } .status-absent { background: #fef3f2; } .status-on_leave { background: #eef4ff; } .status-empty { background: #f8fafc; color: #98a2b3; }
@media (max-width: 900px) { .sidebar { display: none; } .calendar-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
SCSS,
'package.json' => <<<'JSON'
{
    "private": true,
    "scripts": {
        "dev": "npm run development",
        "development": "mix",
        "watch": "mix watch",
        "prod": "npm run production",
        "production": "mix --production"
    },
    "devDependencies": {
        "alpinejs": "^3.14.9",
        "axios": "^1.7.9",
        "bootstrap": "^5.3.3",
        "jquery": "^3.7.1",
        "laravel-mix": "^6.0.49",
        "lodash": "^4.17.21",
        "postcss": "^8.4.49",
        "resolve-url-loader": "^5.0.0",
        "sass": "^1.83.0",
        "sass-loader": "^12.6.0"
    }
}
JSON,
'.env.example' => <<<'ENV'
APP_NAME="Attendance CMS"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance_cms
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"
ENV,
'README.md' => <<<'MD'
# Laravel 9 Employee Attendance & Leave Management System

This is a Laravel 9 / PHP 8.x / MySQL app for employee attendance, shifts, leave requests, short permission requests, role-based access, Excel exports, and ApexCharts analytics.

## Stack

- Laravel 9 with Breeze Blade auth
- MySQL
- spatie/laravel-permission
- maatwebsite/excel
- Bootstrap 5, jQuery, Alpine.js, Select2, SweetAlert2, Font Awesome 5, Boxicons
- ApexCharts
- Laravel Mix

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `attendance_cms`, then update `.env` if your credentials differ.

```bash
php artisan migrate --seed
npm install
npm run dev
php artisan serve
```

## Default login

- Email: `admin@example.com`
- Password: `password`

Seeded employee accounts use `employee1@example.com` through `employee20@example.com`, all with password `password`.

## Notes

The app follows the requested modular namespace convention under `app/cms/*`, with views under `resources/views/cms/*`. Spatie permission middleware protects route groups, and sidebar links render through `@can` checks.
MD,
];

foreach (array_merge($files, $migrations, $seeders, $exports, $routesAndViews, $moreViews, $assets) as $path => $contents) {
    put_file($path, $contents);
}

