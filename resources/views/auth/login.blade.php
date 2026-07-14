<x-guest-layout>
<div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="login-card p-4 p-md-5">
        <div class="text-center mb-4"><div class="login-logo mx-auto">AC</div><h1 class="h4 mt-3 mb-1">Employee Attendance</h1><p class="text-muted mb-0">Sign in to manage attendance, leave, and permissions.</p></div>
        <x-auth-session-status class="mb-4" :status="session('status')" />
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
            <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
            <div class="d-flex justify-content-between align-items-center mb-4"><label class="form-check"><input class="form-check-input" type="checkbox" name="remember"> <span class="form-check-label">Remember me</span></label>@if(Route::has('password.request'))<a href="{{ route('password.request') }}">Forgot password?</a>@endif</div>
            <button class="btn btn-primary w-100 py-2"><i class="fas fa-sign-in-alt"></i> Sign in</button>
        </form>
    </div>
</div>
</x-guest-layout>