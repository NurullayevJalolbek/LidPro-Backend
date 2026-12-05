<?php

namespace App\Http\Middleware;

use App\Models\EducationCenter;
use App\Services\Crm\CenterTeam;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class UseEducationCenter
{
    public function __construct(private CenterTeam $team) {}

    public function handle(Request $request, Closure $next): Response
    {
        $center = EducationCenter::query()->findOrFail($request->route('center'));
        Gate::authorize('enter', $center);
        $request->route()->setParameter('center', $center);

        return $this->team->run($center, $request->user(), fn () => $next($request));
    }
}
