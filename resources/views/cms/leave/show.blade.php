@extends('layouts.app')
@section('title','Leave Details')
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="mb-1">{{ $leaveRequest->employee->user->name }}</h2>
                    <p class="text-muted mb-0">{{ $leaveRequest->employee->employee_code }} · {{ $leaveRequest->employee->department->name }}</p>
                </div>
                <span class="badge {{ $leaveRequest->status === 'approved' ? 'bg-success' : ($leaveRequest->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($leaveRequest->status) }}</span>
            </div>
            <table class="table">
                <tr><th>Leave type</th><td>{{ $leaveRequest->leaveType->name }}</td></tr>
                <tr><th>From</th><td>{{ $leaveRequest->from_date->format('Y-m-d') }}</td></tr>
                <tr><th>To</th><td>{{ $leaveRequest->to_date->format('Y-m-d') }}</td></tr>
                <tr><th>Total days</th><td>{{ $leaveRequest->total_days }}</td></tr>
                <tr><th>Reason</th><td>{{ $leaveRequest->reason }}</td></tr>
                <tr><th>Approved / rejected by</th><td>{{ optional($leaveRequest->approver)->name ?: 'Not reviewed' }}</td></tr>
                <tr><th>Reviewed at</th><td>{{ optional($leaveRequest->approved_at)->format('Y-m-d H:i') ?: 'Not reviewed' }}</td></tr>
                @if($leaveRequest->rejection_reason)<tr><th>Rejection reason</th><td>{{ $leaveRequest->rejection_reason }}</td></tr>@endif
                @if($leaveRequest->document_path)<tr><th>Document</th><td>{{ $leaveRequest->document_path }}</td></tr>@endif
            </table>
            <a class="btn btn-outline-secondary" href="{{ route('leave.index') }}">Back to leave requests</a>
        </div>
    </div>
</div>
@endsection
