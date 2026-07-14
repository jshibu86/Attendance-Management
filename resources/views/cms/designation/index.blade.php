@extends('layouts.app')
@section('title','Designations')
@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form class="row g-2 mb-3">
    <div class="col-md-4"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search designations"></div>
    <div class="col-md-4"><select class="form-select" name="department_id"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id')==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
    <div class="col-md-2 text-end">@can('designations.manage')<a class="btn btn-primary" href="{{ route('designations.create') }}"><i class="fas fa-plus"></i> Designation</a>@endcan</div>
</form>
<div class="panel">
    <table class="table align-middle">
        <thead><tr><th>Title</th><th>Department</th><th>Employees</th><th></th></tr></thead>
        <tbody>
        @foreach($designations as $designation)
            <tr>
                <td>{{ $designation->title }}</td>
                <td>{{ $designation->department->name }}</td>
                <td>{{ $designation->employees_count }}</td>
                <td class="text-end">
                    @can('designations.manage')
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('designations.edit', $designation) }}">Edit</a>
                    <form class="d-inline confirm-form" method="post" action="{{ route('designations.destroy', $designation) }}">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $designations->links() }}
</div>
@endsection
