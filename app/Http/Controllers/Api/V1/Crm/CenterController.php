<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\UpdateCenterRequest;
use App\Http\Resources\Crm\CenterResource;
use App\Http\Resources\Crm\SettingsCountsResource;
use App\Services\Crm\CenterContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CenterController extends Controller
{
    public function __construct(private CenterContract $centers) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->centers->available($request->user())]);
    }

    public function show(Request $request): CenterResource
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewCenter]);

        return new CenterResource($center);
    }

    public function settingsCounts(Request $request): SettingsCountsResource
    {
        return new SettingsCountsResource($this->centers->settingsCounts($request->route('center'), $request->user()));
    }

    public function update(UpdateCenterRequest $request): CenterResource
    {
        return new CenterResource($this->centers->update($request->route('center'), $request->validated()));
    }
}
