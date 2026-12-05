<?php

namespace App\Services\Crm;

use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\User;
use App\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Collection;

class BranchService implements BranchContract
{
    public function visible(EducationCenter $center, User $user): Collection
    {
        return BranchScope::apply(Branch::query(), $center, $user, 'id')->orderBy('name')->orderBy('id')->get();
    }

    public function create(EducationCenter $center, array $attributes): Branch
    {
        return $center->branches()->create($attributes)->refresh();
    }

    public function update(Branch $branch, array $attributes): Branch
    {
        $branch->update($attributes);

        return $branch;
    }
}
