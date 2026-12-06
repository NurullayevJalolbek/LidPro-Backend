<?php

namespace App\Policies;

use App\Enums\CenterPermission;
use App\Models\EducationCenter;
use App\Models\User;

class EducationCenterPolicy
{
    public function enter(User $user, EducationCenter $center): bool
    {
        return $user->is_active && ($center->isOwnedBy($user)
            || ($center->is_active && $center->members()->wherePivot('is_active', true)->whereKey($user->getKey())->exists()));
    }

    public function access(User $user, EducationCenter $center, CenterPermission $permission): bool
    {
        if ($center->isOwnedBy($user)) {
            return $user->is_active;
        }

        return $permission->isDelegable()
            && getPermissionsTeamId() === $center->getKey()
            && $user->is_active
            && $center->is_active
            && $user->checkPermissionTo($permission, 'web');
    }
}
