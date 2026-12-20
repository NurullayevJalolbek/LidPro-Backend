<?php

namespace App\Services\Admin;

use App\Models\EducationCenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlatformContract
{
    public function overview(): array;

    public function centers(array $filters): LengthAwarePaginator;

    public function center(int $id): EducationCenter;
}
