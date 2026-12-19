<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Requests\Leads\AssignLeadsRequest;
use App\Http\Requests\Leads\LeadListRequest;
use App\Http\Requests\Leads\MoveLeadRequest;
use App\Http\Requests\Leads\SaveLeadPipelineRequest;
use App\Http\Requests\Leads\SaveLeadRequest;
use App\Http\Resources\Crm\LeadResource;
use App\Services\Leads\LeadContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LeadController
{
    public function __construct(private LeadContract $leads) {}

    public function assign(AssignLeadsRequest $request): JsonResponse
    {
        $count = $this->leads->assign($request->route('center'), $request->user(), $request->validated());

        return response()->json(['data' => ['assigned' => $count]]);
    }

    public function options(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewLeads]);

        return response()->json(['data' => $this->leads->options($center, $request->user())]);
    }

    public function index(LeadListRequest $request): JsonResponse
    {
        $center = $request->route('center');
        $result = $this->leads->browse($center, $request->user(), $request->validated());

        if (isset($result['list'])) {
            return LeadResource::collection($result['list'])->response();
        }

        return response()->json(['data' => array_map(fn (array $column) => [
            ...$column, 'leads' => LeadResource::collection($column['leads'])->resolve($request),
        ], $result['columns'])]);
    }

    public function show(Request $request): LeadResource
    {
        $center = $request->route('center');
        $lead = (int) $request->route('lead');
        Gate::authorize('access', [$center, CenterPermission::ViewLeads]);

        return new LeadResource($this->leads->find($center, $request->user(), $lead));
    }

    public function save(SaveLeadRequest $request): JsonResponse
    {
        $center = $request->route('center');
        $lead = $request->route('lead');

        return (new LeadResource($this->leads->save($center, $request->user(), $request->validated(), $lead === null ? null : (int) $lead)))
            ->response()->setStatusCode($lead ? 200 : 201);
    }

    public function move(MoveLeadRequest $request): LeadResource
    {
        $center = $request->route('center');
        $lead = (int) $request->route('lead');

        return new LeadResource($this->leads->move($center, $request->user(), $lead, $request->validated('stage')));
    }

    public function accept(Request $request): LeadResource
    {
        $center = $request->route('center');
        $lead = (int) $request->route('lead');
        Gate::authorize('access', [$center, CenterPermission::ManageLeads]);

        return new LeadResource($this->leads->accept($center, $request->user(), $lead));
    }

    public function archive(Request $request): LeadResource
    {
        $center = $request->route('center');
        $lead = (int) $request->route('lead');
        Gate::authorize('access', [$center, CenterPermission::ManageLeads]);

        return new LeadResource($this->leads->archive($center, $request->user(), $lead, $request->routeIs('*.leads.archive')));
    }

    public function pipeline(SaveLeadPipelineRequest $request): JsonResponse
    {
        $center = $request->route('center');
        $pipeline = $request->route('pipeline');
        $record = $this->leads->savePipeline($center, $request->validated(), $pipeline === null ? null : (int) $pipeline);

        return response()->json(['data' => $record->only(['id', 'name', 'stage_labels', 'layout'])], $pipeline ? 200 : 201);
    }
}
