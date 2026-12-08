<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Support\Collection;

interface CenterContract
{
    public function available(User $user): Collection;

    /** @return array{members: ?int, branches: ?int} */
    public function settingsCounts(EducationCenter $center, User $user): array;

    public function update(EducationCenter $center, array $attributes): EducationCenter;
}
