<?php

namespace App\Services\Schedule;

use App\Models\EducationCenter;
use App\Models\User;

interface ScheduleContract
{
    public function week(EducationCenter $center, User $user, array $input): array;

    public function resource(EducationCenter $center, User $user, array $input): int;

    public function lesson(EducationCenter $center, User $user, array $input): array;

    public function cancel(EducationCenter $center, User $user, int $id, int $version): void;
}
