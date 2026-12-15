<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Requests\Leads\SaveMetaConnectionRequest;
use App\Services\Leads\LeadContract;
use App\Services\Leads\MetaLeads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MetaLeadController
{
    public function __construct(private MetaLeads $meta, private LeadContract $leads) {}

    public function index(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageLeadSettings]);

        return response()->json(['data' => [
            ...$this->meta->settings($center),
            ...$this->leads->options($center, $request->user()),
        ]]);
    }

    public function connect(SaveMetaConnectionRequest $request): JsonResponse
    {
        $center = $request->route('center');
        $this->meta->connect($center, $request->validated());

        return $this->index($request);
    }

    public function disconnect(Request $request): JsonResponse
    {
        $center = $request->route('center');
        $connection = (int) $request->route('connection');
        Gate::authorize('access', [$center, CenterPermission::ManageLeadSettings]);
        $this->meta->disconnect($center, $connection);

        return $this->index($request);
    }

    public function retry(Request $request): JsonResponse
    {
        $center = $request->route('center');
        $connection = (int) $request->route('connection');
        Gate::authorize('access', [$center, CenterPermission::ManageLeadSettings]);
        $this->meta->retry($center, $connection);

        return $this->index($request);
    }
}
