<?php

namespace App\Scopes;

use App\Enums\RoleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class AssignableCenterRole
{
    public static function apply(Builder|QueryBuilder $query): Builder|QueryBuilder
    {
        $names = RoleType::reservedNames();
        $parameters = implode(', ', array_fill(0, count($names), '?'));

        return $query->whereRaw("LOWER(TRIM(name)) NOT IN ($parameters)", $names);
    }
}
