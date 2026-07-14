@extends('layouts.app')
@section('title', $designation->exists ? 'Edit Designation' : 'Create Designation')
@section('content')
<form class="panel row g-3" method="post" action="{{ $designation->exists ? route('designations.update', $designation) : route('designations.store') }}">
    @csrf
    @if($designation->exists) @method('put') @endif
    <div class="col-md-5">
        <label class="form-label">Department</label>
        <select class="form-select select2" name="department_id">@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id', $designation->department_id) == $department->id)>{{ $department->name }}</option>@endforeach</select>
        @error('department_id')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-5">
        <label class="form-label">Designation title</label>
        <input class="form-control" name="title" value="{{ old('title', $designation->title) }}">
        @error('title')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Save</button></div>
</form>
@endsection
