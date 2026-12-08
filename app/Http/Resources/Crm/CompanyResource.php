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
            'id', 'name', 'logo', 'director_name', 'phone', 'second_phone', 'region', 'district', 'address',
            'region_id', 'locality_id', 'latitude', 'longitude', 'tax_id', 'bank_name', 'bank_code', 'activity_code', 'is_active',
        ]);

        $public['region'] = $company->province?->name ?? $company->region;
        $public['district'] = $company->locality?->name ?? $company->district;

        if (! $request->route('center')->isOwnedBy($request->user())) {
            return $public;
        }

        if ($request->routeIs('api.v1.crm.companies.index')) {
            return [
                ...$public,
                'account_number_last4' => $company->account_number === null ? null : substr($company->account_number, -4),
            ];
        }

        return [...$public, ...$company->only(Company::PRIVATE_FIELDS)];
    }
}
