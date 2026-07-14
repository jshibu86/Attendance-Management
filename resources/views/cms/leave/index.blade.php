@extends('layouts.app')
@section('title','Leave Requests')
@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a class="btn btn-primary" href="{{ route('leave.create') }}"><i class="fas fa-plus"></i> New Leave</a>
        <a class="btn btn-outline-success export-link" href="{{ route('exports.leave', request()->all()) }}"><i class="fas fa-file-excel"></i> Export</a>
    </div>
    <form class="d-flex gap-2">
        <select class="form-select" name="status">
            <option value="">All statuses</option>
            @foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach
        </select>
        <button class="btn btn-outline-primary">Filter</button>
    </form>
</div>
<div class="panel">
    <table class="table align-middle">
        <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Rejection Reason</th><th></th></tr></thead>
        <tbody>
        @foreach($requests as $request)
            <tr>
                <td>{{ $request->employee->user->name }}</td>
                <td>{{ $request->leaveType->name }}</td>
                <td>{{ $request->from_date->format('Y-m-d') }} to {{ $request->to_date->format('Y-m-d') }}</td>
                <td>{{ $request->total_days }}</td>
                <td><span class="badge {{ $request->status === 'approved' ? 'bg-success' : ($request->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($request->status) }}</span></td>
                <td class="text-muted">{{ $request->rejection_reason ? str($request->rejection_reason)->limit(60) : '-' }}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('leave.show', $request) }}">View</a>
                    @if($request->status === 'pending')
                        <form class="d-inline" method="post" action="{{ route('leave.approve', $request) }}">@csrf<button class="btn btn-sm btn-success">Approve</button></form>
                        <form class="d-inline rejection-form" method="post" action="{{ route('leave.reject', $request) }}">@csrf<input type="hidden" name="rejection_reason"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $requests->links() }}
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.rejection-form').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        Swal.fire({
            title: 'Rejection reason',
            input: 'textarea',
            inputPlaceholder: 'Explain why this leave request is rejected',
            inputValidator: value => !value ? 'Please enter a rejection reason.' : undefined,
            showCancelButton: true,
            confirmButtonText: 'Reject request',
            confirmButtonColor: '#dc3545'
        }).then(result => {
            if (result.isConfirmed) {
                form.querySelector('[name="rejection_reason"]').value = result.value;
                form.submit();
            }
        });
    });
});
</script>
@endpush
