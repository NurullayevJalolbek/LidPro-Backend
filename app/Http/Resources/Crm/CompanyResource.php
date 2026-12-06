<?php

namespace App\Http\Resources\Crm;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $company = $this->resource;
        $public = $company->only([
            'id', 'name', 'director_name', 'phone', 'second_phone', 'region', 'district', 'address',
            'tax_id', 'bank_name', 'bank_code', 'activity_code', 'is_active',
        ]);

        if ($request->routeIs('api.v1.crm.companies.index') || ! $request->route('center')->isOwnedBy($request->user())) {
            return $public;
        }

        return [...$public, ...$company->only(Company::PRIVATE_FIELDS)];
    }
}
