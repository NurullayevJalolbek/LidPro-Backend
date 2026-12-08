<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\SavePositionRequest;
use App\Http\Resources\Crm\PositionResource;
use App\Services\Crm\PositionContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PositionController extends Controller
{
    public function __construct(private PositionContract $positions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageAccess]);

        return PositionResource::collection($this->positions->index($center));
    }

    public function save(SavePositionRequest $request): PositionResource
    {
        $id = $request->route('position');

        return new PositionResource($this->positions->save($request->route('center'), $request->validated(), $id === null ? null : (int) $id));
    }

    public function destroy(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageAccess]);
        $this->positions->delete($center, (int) $request->route('position'));

        return response()->json(['data' => null]);
    }
}
