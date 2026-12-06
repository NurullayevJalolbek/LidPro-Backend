<?php

namespace App\Services\Crm;

use App\Models\Company;
use App\Models\EducationCenter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class CompanyService implements CompanyContract
{
    public function list(EducationCenter $center): Collection
    {
        return $center->companies()->orderBy('name')->orderBy('id')->get();
    }

    public function save(EducationCenter $center, array $input, ?Company $company): Company
    {
        try {
            if ($company === null) {
                return $center->companies()->create($input)->refresh();
            }

            $company->update($input);

            return $company;
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['tax_id' => 'Bu STIR shu markazda ro‘yxatdan o‘tgan.']);
        }
    }
}
