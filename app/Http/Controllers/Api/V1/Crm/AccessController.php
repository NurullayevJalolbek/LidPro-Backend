<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\SaveCenterRoleRequest;
use App\Http\Requests\Crm\SaveMemberRequest;
use App\Http\Resources\Crm\BranchResource;
use App\Http\Resources\Crm\CenterMemberResource;
use App\Http\Resources\Crm\CenterRoleResource;
use App\Services\Crm\CenterAccessContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccessController extends Controller
{
    public function __construct(private CenterAccessContract $access) {}

    public function index(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageAccess]);
        $data = $this->access->directory($center);

        return response()->json(['data' => [
            'owner' => new CenterMemberResource($data['owner']),
            'members' => CenterMemberResource::collection($data['members']),
            'positions' => $data['positions'],
            'companies' => $data['companies'],
            'roles' => CenterRoleResource::collection($data['roles']),
            'branches' => BranchResource::collection($data['branches']),
            'permissions' => $data['permissions'],
        ]]);
    }

    public function store(SaveMemberRequest $request): CenterMemberResource
    {
        return new CenterMemberResource($this->access->createMember($request->route('center'), $request->validated()));
    }

    public function attach(SaveMemberRequest $request): CenterMemberResource
    {
        return new CenterMemberResource($this->access->attachMember($request->route('center'), $request->validated()));
    }

    public function update(SaveMemberRequest $request): CenterMemberResource
    {
        return new CenterMemberResource($this->access->updateMember($request->route('center'), (int) $request->route('member'), $request->validated()));
    }

    public function deleteMember(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageAccess]);
        $this->access->deleteMember($center, (int) $request->route('member'));

        return response()->json(['data' => null]);
    }

    public function deleteRole(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageAccess]);
        $this->access->deleteRole($center, (int) $request->route('role'));

        return response()->json(['data' => null]);
    }

    public function saveRole(SaveCenterRoleRequest $request): CenterRoleResource
    {
        return new CenterRoleResource($this->access->saveRole($request->route('center'), $request->validated(), $request->role()));
    }
}
