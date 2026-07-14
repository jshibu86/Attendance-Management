<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleOrPermission
{
    public function handle(Request $request, Closure $next, string $ability)
    {
        $user = $request->user();

        abort_unless($user && ($user->hasRole($ability) || $user->can($ability)), 403);

        return $next($request);
    }
}