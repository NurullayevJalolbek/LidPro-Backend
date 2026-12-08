<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\SaveBranchRequest;
use App\Http\Resources\Crm\BranchCompanyOptionResource;
use App\Http\Resources\Crm\BranchResource;
use App\Services\Crm\BranchContract;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    public function __construct(private BranchContract $branches) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewBranches]);

        return BranchResource::collection($this->branches->visible($center, $request->user()));
    }

    public function companyOptions(Request $request): AnonymousResourceCollection
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::EditBranch]);

        return BranchCompanyOptionResource::collection($this->branches->companyOptions($center));
    }

    public function store(SaveBranchRequest $request): BranchResource
    {
        return new BranchResource($this->branches->create($request->route('center'), $request->validated()));
    }

    public function update(SaveBranchRequest $request): BranchResource
    {
        return new BranchResource($this->branches->update($request->branch(), $request->validated()));
    }
}
