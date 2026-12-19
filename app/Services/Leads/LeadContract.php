<?php

namespace App\Services\Leads;

use App\Models\EducationCenter;
use App\Models\Lead;
use App\Models\LeadPipeline;
use App\Models\User;

interface LeadContract
{
    public function options(EducationCenter $center, User $user): array;

    public function browse(EducationCenter $center, User $user, array $filters): array;

    public function find(EducationCenter $center, User $user, int $id): Lead;

    public function save(EducationCenter $center, User $user, array $input, ?int $id): Lead;

    public function assign(EducationCenter $center, User $user, array $input): int;

    public function move(EducationCenter $center, User $user, int $id, string $stage): Lead;

    public function accept(EducationCenter $center, User $user, int $id): Lead;

    public function archive(EducationCenter $center, User $user, int $id, bool $archive): Lead;

    public function savePipeline(EducationCenter $center, array $input, ?int $id): LeadPipeline;
}
