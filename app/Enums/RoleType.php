<?php

namespace App\Enums;

enum RoleType: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super-admin',
            self::Admin => 'Admin',
        };
    }
}
