@extends('layouts.app')
@section('title', $department->exists ? 'Edit Department' : 'Create Department')
@section('content')
<form class="panel row g-3" method="post" action="{{ $department->exists ? route('departments.update', $department) : route('departments.store') }}">
    @csrf
    @if($department->exists) @method('put') @endif
    <div class="col-md-5">
        <label class="form-label">Department name</label>
        <input class="form-control" name="name" value="{{ old('name', $department->name) }}">
        @error('name')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">@foreach(['active','inactive'] as $status)<option value="{{ $status }}" @selected(old('status', $department->status ?: 'active') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Default shift</label>
        <select class="form-select select2" name="shift_id"><option value="">No department default</option>@foreach($shifts as $shift)<option value="{{ $shift->id }}" @selected(old('shift_id', $department->shift_id) == $shift->id)>{{ $shift->name }}</option>@endforeach</select>
    </div>
    <div class="col-12"><button class="btn btn-primary">Save department</button> <a class="btn btn-outline-secondary" href="{{ route('departments.index') }}">Cancel</a></div>
</form>
@endsection
