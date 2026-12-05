<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveApiUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->currentAccessToken() instanceof PersonalAccessToken, 401);
        abort_unless($user->is_active, 403, 'Bu akkaunt faol emas.');

        return $next($request);
    }
}
