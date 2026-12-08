<?php

namespace App\Services\Crm;

use App\Models\Company;
use App\Models\EducationCenter;
use Illuminate\Database\Eloquent\Collection;

interface CompanyContract
{
    public function locations(): Collection;

    public function list(EducationCenter $center): Collection;

    public function save(EducationCenter $center, array $input, ?Company $company): Company;
}
