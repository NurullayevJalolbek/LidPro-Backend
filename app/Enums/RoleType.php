<?php

namespace App\Enums;

enum RoleType: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';

    public static function reservedNames(): array
    {
        return [self::Admin->value, self::SuperAdmin->value, 'super_admin', 'super admin'];
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super-admin',
            self::Admin => 'Admin',
        };
    }
}
