<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\Position;
use Illuminate\Database\Eloquent\Collection;

interface PositionContract
{
    public function index(EducationCenter $center): Collection;

    public function save(EducationCenter $center, array $input, ?int $id = null): Position;

    public function delete(EducationCenter $center, int $id): void;
}
