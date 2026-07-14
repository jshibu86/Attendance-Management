@extends('layouts.app')
@section('title','Attendance History')
@section('content')
<form class="row g-2 mb-3">
    <div class="col-md-2"><input class="form-control" type="date" name="from_date" value="{{ request('from_date', now()->startOfMonth()->toDateString()) }}"></div>
    <div class="col-md-2"><input class="form-control" type="date" name="to_date" value="{{ request('to_date', now()->toDateString()) }}"></div>
    <div class="col-md-3">
        <select class="form-select select2" name="employee_id">
            <option value="">All employees</option>
            @foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->employee_code }} - {{ $employee->user->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="department_id">
            <option value="">All departments</option>
            @foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="status">
            <option value="">Any status</option>
            @foreach(['present','absent','late','half_day','on_leave'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-1 d-grid"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="panel">
    <table class="table align-middle">
        <thead><tr><th>Date</th><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Status</th><th>Late</th><th>Early Leave</th><th>Remarks</th></tr></thead>
        <tbody>
        @foreach($attendances as $attendance)
            <tr>
                <td>{{ $attendance->date->format('Y-m-d') }}</td>
                <td>{{ $attendance->employee->employee_code }}<br><small class="text-muted">{{ $attendance->employee->user->name }}</small></td>
                <td>{{ optional($attendance->employee->department)->name }}</td>
                <td>{{ $attendance->check_in ?: '-' }}</td>
                <td>{{ $attendance->check_out ?: '-' }}</td>
                <td><span class="badge {{ $attendance->status === 'present' ? 'bg-success' : ($attendance->status === 'late' ? 'bg-warning text-dark' : ($attendance->status === 'absent' ? 'bg-danger' : 'bg-info')) }}">{{ ucfirst(str_replace('_', ' ', $attendance->status)) }}</span></td>
                <td>{{ $attendance->late_minutes }} min</td>
                <td>{{ $attendance->early_leave_minutes }} min</td>
                <td>{{ $attendance->remarks ?: '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $attendances->links() }}
</div>
@endsection
