<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Support\Collection;

interface CenterContract
{
    public function available(User $user): Collection;

    public function update(EducationCenter $center, array $attributes): EducationCenter;
}
