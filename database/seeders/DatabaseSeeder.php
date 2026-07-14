<?php

namespace Database\Seeders;

use App\cms\attendance\Models\Attendance;
use App\cms\configuration\Models\CompanySetting;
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
        $permissions = ['employees.view','employees.create','employees.edit','employees.delete','departments.manage','designations.manage','attendance.mark','attendance.export','leave.request','leave.approve','leave.manage','permission.request','permission.approve','permission.manage','reports.view','roles.manage','shifts.manage','settings.manage'];
        foreach ($permissions as $permission) Permission::firstOrCreate(['name' => $permission]);
        $super = Role::firstOrCreate(['name' => 'Super Admin']); $super->syncPermissions($permissions);
        $hr = Role::firstOrCreate(['name' => 'HR Manager']); $hr->syncPermissions(array_diff($permissions, ['roles.manage']));
        $head = Role::firstOrCreate(['name' => 'Department Head']); $head->syncPermissions(['employees.view','attendance.mark','leave.approve','permission.approve','reports.view']);
        $employeeRole = Role::firstOrCreate(['name' => 'Employee']); $employeeRole->syncPermissions(['leave.request','permission.request','reports.view']);

        $admin = User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Super Admin', 'password' => Hash::make('password')]);
        $admin->assignRole($super);
        CompanySetting::firstOrCreate([], ['company_name' => 'Attendance CMS', 'email' => 'hr@example.com', 'phone' => '555-0100', 'about' => 'Employee attendance, leave, and permission management portal.']);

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
