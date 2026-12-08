<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Spatie\Permission\Models\Role;

interface CenterAccessContract
{
    public function directory(EducationCenter $center): array;

    public function createMember(EducationCenter $center, array $input): User;

    public function attachMember(EducationCenter $center, array $input): User;

    public function updateMember(EducationCenter $center, int $id, array $input): User;

    public function deleteMember(EducationCenter $center, int $id): void;

    public function deleteRole(EducationCenter $center, int $id): void;

    public function saveRole(EducationCenter $center, array $input, ?Role $role = null): Role;
}
