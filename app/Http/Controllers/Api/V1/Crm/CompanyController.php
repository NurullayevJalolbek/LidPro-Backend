<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\SaveCompanyRequest;
use App\Http\Resources\Crm\CompanyResource;
use App\Http\Resources\Crm\RegionOptionResource;
use App\Services\Crm\CompanyContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function __construct(private CompanyContract $companies) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewCompanies]);

        return CompanyResource::collection($this->companies->list($center));
    }

    public function locations(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('access', [$request->route('center'), CenterPermission::ManageCompanies]);

        return RegionOptionResource::collection($this->companies->locations());
    }

    public function show(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewCompanies]);

        return CompanyResource::make($center->companies()->with(['province:id,name', 'locality:id,name'])->findOrFail($request->route('company')))
            ->response()->header('Cache-Control', 'no-store');
    }

    public function save(SaveCompanyRequest $request): JsonResponse
    {
        return CompanyResource::make($this->companies->save($request->route('center'), $request->validated(), $request->company()))
            ->response()->header('Cache-Control', 'no-store');
    }
}
