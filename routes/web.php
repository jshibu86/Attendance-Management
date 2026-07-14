<?php

use App\cms\attendance\Controllers\AttendanceController;
use App\cms\configuration\Controllers\ConfigurationController;
use App\cms\dashboard\Controllers\DashboardController;
use App\cms\department\Controllers\DepartmentController;
use App\cms\designation\Controllers\DesignationController;
use App\cms\employee\Controllers\EmployeeController;
use App\cms\Exports\DailyAttendanceExport;
use App\cms\Exports\LeaveRequestsExport;
use App\cms\Exports\PermissionRequestsExport;
use App\cms\leave\Controllers\LeaveController;
use App\cms\permission_request\Controllers\PermissionRequestController;
use App\cms\role_permission\Controllers\RolePermissionController;
use App\cms\shift\Controllers\ShiftController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::get('/', fn () => view('auth.login'))->middleware('guest');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('role_or_permission:reports.view')->name('dashboard');
    Route::get('/dashboard/charts', [DashboardController::class, 'chartData'])->middleware('role_or_permission:reports.view')->name('dashboard.charts');

    Route::resource('employees', EmployeeController::class)->middleware('role_or_permission:employees.view');
    Route::resource('departments', DepartmentController::class)->except('show')->middleware('role_or_permission:employees.view');
    Route::resource('designations', DesignationController::class)->except('show')->middleware('role_or_permission:employees.view');
    Route::resource('shifts', ShiftController::class)->except('show')->middleware('role_or_permission:shifts.manage');
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('role_or_permission:attendance.mark')->name('attendance.index');
    Route::post('attendance', [AttendanceController::class, 'store'])->middleware('role_or_permission:attendance.mark')->name('attendance.store');
    Route::get('attendance-history', [AttendanceController::class, 'history'])->middleware('role_or_permission:reports.view')->name('attendance.history');
    Route::get('attendance/monthly/{employee?}', [AttendanceController::class, 'monthly'])->middleware('role_or_permission:reports.view')->name('attendance.monthly');

    Route::get('leave', [LeaveController::class, 'index'])->middleware('role_or_permission:leave.request')->name('leave.index');
    Route::get('leave/create', [LeaveController::class, 'create'])->middleware('role_or_permission:leave.request')->name('leave.create');
    Route::post('leave', [LeaveController::class, 'store'])->middleware('role_or_permission:leave.request')->name('leave.store');
    Route::get('leave/{leaveRequest}', [LeaveController::class, 'show'])->middleware('role_or_permission:leave.request')->name('leave.show');
    Route::post('leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->middleware('role_or_permission:leave.approve')->name('leave.approve');
    Route::post('leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->middleware('role_or_permission:leave.approve')->name('leave.reject');
    Route::get('leave-types', [LeaveController::class, 'types'])->middleware('role_or_permission:leave.manage')->name('leave-types.index');
    Route::post('leave-types', [LeaveController::class, 'storeType'])->middleware('role_or_permission:leave.manage')->name('leave-types.store');

    Route::resource('permission-requests', PermissionRequestController::class)->only(['index','create','store'])->middleware('role_or_permission:permission.request');
    Route::post('permission-requests/{permissionRequest}/approve', [PermissionRequestController::class, 'approve'])->middleware('role_or_permission:permission.approve')->name('permission-requests.approve');
    Route::post('permission-requests/{permissionRequest}/reject', [PermissionRequestController::class, 'reject'])->middleware('role_or_permission:permission.approve')->name('permission-requests.reject');

    Route::resource('roles', RolePermissionController::class)->except('show','destroy')->middleware('role_or_permission:roles.manage');
    Route::get('configuration', [ConfigurationController::class, 'edit'])->name('configuration.edit');
    Route::put('configuration', [ConfigurationController::class, 'update'])->name('configuration.update');
    Route::get('exports/daily-attendance', fn () => Excel::download(new DailyAttendanceExport(request('date', now()->toDateString())), 'daily-attendance.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.daily-attendance');
    Route::get('exports/leave', fn () => Excel::download(new LeaveRequestsExport(request()->all()), 'leave-requests.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.leave');
    Route::get('exports/permissions', fn () => Excel::download(new PermissionRequestsExport(request()->all()), 'permission-requests.xlsx'))->middleware('role_or_permission:attendance.export')->name('exports.permissions');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
