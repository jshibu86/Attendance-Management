@extends('layouts.app')
@section('title','Departments')
@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form class="row g-2 mb-3">
    <div class="col-md-5"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search departments"></div>
    <div class="col-md-3"><select class="form-select" name="status"><option value="">Any status</option>@foreach(['active','inactive'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
    <div class="col-md-2 text-end">@can('departments.manage')<a class="btn btn-primary" href="{{ route('departments.create') }}"><i class="fas fa-plus"></i> Department</a>@endcan</div>
</form>
<div class="panel">
    <table class="table align-middle">
        <thead><tr><th>Name</th><th>Status</th><th>Default Shift</th><th>Designations</th><th>Employees</th><th></th></tr></thead>
        <tbody>
        @foreach($departments as $department)
            <tr>
                <td>{{ $department->name }}</td>
                <td><span class="badge {{ $department->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $department->status }}</span></td>
                <td>{{ optional($department->shift)->name ?: 'Not assigned' }}</td>
                <td>{{ $department->designations_count }}</td>
                <td>{{ $department->employees_count }}</td>
                <td class="text-end">
                    @can('departments.manage')
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('departments.edit', $department) }}">Edit</a>
                    <form class="d-inline confirm-form" method="post" action="{{ route('departments.destroy', $department) }}">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $departments->links() }}
</div>
@endsection
