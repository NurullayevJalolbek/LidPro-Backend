<?php

namespace App\Http\Middleware;

use App\Enums\Panel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePanel
{
    public function handle(Request $request, Closure $next, string $panel): Response
    {
        abort_unless(Panel::forRole($request->user()->role_slug)->value === $panel, 403);

        return $next($request);
    }
}
