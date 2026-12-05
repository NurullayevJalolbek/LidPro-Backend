<?php

namespace App\Scopes;

use App\Models\BranchUser;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BranchScope
{
    public static function apply(Builder $query, EducationCenter $center, User $user, string $branchKey = 'branch_id'): Builder
    {
        $model = $query->getModel();
        $query->where($model->qualifyColumn('center_id'), $center->getKey());

        if (! $center->isOwnedBy($user)) {
            $query->whereIn($model->qualifyColumn($branchKey), BranchUser::query()
                ->select('branch_id')
                ->where('center_id', $center->getKey())
                ->where('user_id', $user->getKey())
                ->whereHas('branch', fn (Builder $branches) => $branches->where('is_active', true)));
        }

        return $query;
    }
}
