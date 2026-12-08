<?php

namespace App\Services\Crm;

use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface BranchContract
{
    public function visible(EducationCenter $center, User $user): Collection;

    public function companyOptions(EducationCenter $center): Collection;

    public function create(EducationCenter $center, array $attributes): Branch;

    public function update(Branch $branch, array $attributes): Branch;
}
