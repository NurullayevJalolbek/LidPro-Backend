<?php

namespace App\Services\Students;

use App\Models\EducationCenter;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface StudentContract
{
    public function list(EducationCenter $center, User $user, array $filters): LengthAwarePaginator;

    public function find(EducationCenter $center, User $user, int $id): Student;

    public function save(EducationCenter $center, User $user, array $input, ?int $id = null): Student;

    public function archive(EducationCenter $center, User $user, int $id, bool $archive): Student;

    public function options(EducationCenter $center, User $user): array;

    public function statistics(EducationCenter $center, User $user, array $filters): array;

    public function createGroup(EducationCenter $center, array $input): StudentGroup;

    public function assign(EducationCenter $center, User $user, int $id, ?int $group): Student;

    /** @return iterable<Student> */
    public function export(EducationCenter $center, User $user, array $filters): iterable;
}
