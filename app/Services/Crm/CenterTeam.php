<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Closure;

class CenterTeam
{
    /** @template T @param Closure(): T $callback @return T */
    public function run(EducationCenter $center, User $user, Closure $callback): mixed
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($center->getKey());
        $user->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previous);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
