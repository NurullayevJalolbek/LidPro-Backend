<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CenterDirectoryRequest;
use App\Http\Resources\AdminCenterResource;
use App\Services\Admin\PlatformContract;
use Illuminate\Http\JsonResponse;

class PlatformController extends Controller
{
    public function __construct(private PlatformContract $platform) {}

    public function overview(): JsonResponse
    {
        return response()->json(['data' => $this->platform->overview()]);
    }

    public function centers(CenterDirectoryRequest $request): JsonResponse
    {
        $rows = $this->platform->centers($request->validated());

        return response()->json([
            'data' => AdminCenterResource::collection($rows->items()),
            'page' => $rows->currentPage(),
            'pages' => $rows->lastPage(),
            'total' => $rows->total(),
        ]);
    }

    public function center(int $id): AdminCenterResource
    {
        return new AdminCenterResource($this->platform->center($id));
    }
}
