<?php

namespace App\Services\Crm;

use App\Models\Company;
use App\Models\EducationCenter;
use App\Models\Region;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyService implements CompanyContract
{
    public function locations(): Collection
    {
        return Region::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'region_id']);
    }

    public function list(EducationCenter $center): Collection
    {
        return $center->companies()->with(['province:id,name', 'locality:id,name'])->orderBy('name')->orderBy('id')->get();
    }

    public function save(EducationCenter $center, array $input, ?Company $company): Company
    {
        if (array_key_exists('region_id', $input)) {
            $input['region'] = null;
        }
        if (array_key_exists('locality_id', $input)) {
            $input['district'] = null;
        }

        try {
            if ($company === null) {
                return $center->companies()->create($input)->refresh()->load(['province:id,name', 'locality:id,name']);
            }

            return DB::transaction(function () use ($center, $input, $company): Company {
                $record = $center->companies()->lockForUpdate()->findOrFail($company->id);
                $record->update($input);

                return $record->load(['province:id,name', 'locality:id,name']);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['tax_id' => 'Bu STIR shu markazda ro‘yxatdan o‘tgan.']);
        }
    }
}
