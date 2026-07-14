<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $companySettings->company_name ?? config('app.name', 'Attendance CMS') }}</title>
    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
</head>
<body>
<div class="d-flex min-vh-100">
    @include('cms.partials.sidebar')
    <main class="flex-grow-1 bg-light">
        <nav class="navbar navbar-light bg-white border-bottom px-4">
            <span class="navbar-brand mb-0 h1">@yield('title', 'Dashboard')</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
        </nav>
        <div class="container-fluid py-4">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ mix('js/app.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>$('.select2').select2({width:'100%'});document.querySelectorAll('.confirm-form').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();Swal.fire({title:'Are you sure?',icon:'warning',showCancelButton:true}).then(r=>{if(r.isConfirmed)f.submit()})}))</script>
@stack('scripts')
</body>
</html>
