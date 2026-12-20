<?php

namespace App\Enums;

enum Panel: string
{
    case Admin = 'admin';
    case Crm = 'crm';

    public static function forRole(?RoleType $role): self
    {
        return $role === RoleType::SuperAdmin ? self::Admin : self::Crm;
    }
}
