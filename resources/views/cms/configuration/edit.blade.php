@extends('layouts.app')
@section('title','Configuration Settings')
@section('content')
<form class="panel row g-3" method="post" action="{{ route('configuration.update') }}" enctype="multipart/form-data">
    @csrf
    @method('put')
    <div class="col-md-6">
        <label class="form-label">Company name</label>
        <input class="form-control" name="company_name" value="{{ old('company_name', $settings->company_name) }}">
        @error('company_name')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Email</label>
        <input class="form-control" name="email" value="{{ old('email', $settings->email) }}">
        @error('email')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Phone</label>
        <input class="form-control" name="phone" value="{{ old('phone', $settings->phone) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Website</label>
        <input class="form-control" name="website" value="{{ old('website', $settings->website) }}" placeholder="https://example.com">
        @error('website')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Address line 1</label>
        <input class="form-control" name="address_line_1" value="{{ old('address_line_1', $settings->address_line_1) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Address line 2</label>
        <input class="form-control" name="address_line_2" value="{{ old('address_line_2', $settings->address_line_2) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">City</label>
        <input class="form-control" name="city" value="{{ old('city', $settings->city) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">State</label>
        <input class="form-control" name="state" value="{{ old('state', $settings->state) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Country</label>
        <input class="form-control" name="country" value="{{ old('country', $settings->country) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Postal code</label>
        <input class="form-control" name="postal_code" value="{{ old('postal_code', $settings->postal_code) }}">
    </div>
    <div class="col-md-12">
        <label class="form-label">Company details</label>
        <textarea class="form-control" rows="5" name="about">{{ old('about', $settings->about) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Company logo</label>
        <input class="form-control" type="file" name="logo" accept="image/*">
        @error('logo')<small class="text-danger">{{ $message }}</small>@enderror
        @if($settings->logo_path)<small class="text-muted d-block mt-2">Current logo: {{ $settings->logo_path }}</small>@endif
    </div>
    <div class="col-12"><button class="btn btn-primary">Save settings</button></div>
</form>
@endsection
