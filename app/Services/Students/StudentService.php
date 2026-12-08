<?php

namespace App\Services\Students;

use App\Enums\StudentStatus;
use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\Region;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentService implements StudentContract
{
    private function visible(EducationCenter $center, User $user): Builder
    {
        return BranchScope::apply(Student::query(), $center, $user);
    }

    private function filtered(EducationCenter $center, User $user, array $filters): Builder
    {
        $query = $this->visible($center, $user);
        ! empty($filters['archived']) ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at');
        foreach (['branch_id', 'region_id', 'locality_id', 'status', 'gender', 'nationality', 'group_id'] as $key) {
            if (filled($filters[$key] ?? null)) {
                $query->where($key === 'group_id' ? 'student_group_id' : $key, $filters[$key]);
            }
        }
        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($search)).'%';
            $query->where(function (Builder $matches) use ($search, $pattern): void {
                $matches->whereRaw("LOWER(first_name || ' ' || last_name || ' ' || COALESCE(middle_name, '')) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(last_name || ' ' || first_name || ' ' || COALESCE(middle_name, '')) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$pattern]);
                if (ctype_digit($search) && strlen($search) <= 18) {
                    $matches->orWhereKey((int) $search);
                }
            });
        }

        return $query;
    }

    public function list(EducationCenter $center, User $user, array $filters): LengthAwarePaginator
    {
        return $this->filtered($center, $user, $filters)->with(['branch:id,name', 'group:id,name', 'province:id,name', 'locality:id,name'])
            ->latest('id')->paginate((int) ($filters['per_page'] ?? 20), page: (int) ($filters['page'] ?? 1));
    }

    public function find(EducationCenter $center, User $user, int $id): Student
    {
        return $this->visible($center, $user)->with(['branch:id,name', 'group:id,name', 'province:id,name', 'locality:id,name'])->findOrFail($id);
    }

    public function save(EducationCenter $center, User $user, array $input, ?int $id = null): Student
    {
        return DB::transaction(function () use ($center, $user, $input, $id): Student {
            $student = $id === null ? new Student(['center_id' => $center->id]) : $this->visible($center, $user)->lockForUpdate()->findOrFail($id);
            abort_if($student->archived_at !== null, 409, 'Avval o‘quvchini arxivdan qaytaring.');
            if ($student->student_group_id !== null && $student->branch_id !== (int) $input['branch_id']) {
                throw ValidationException::withMessages(['branch_id' => 'Filialni almashtirishdan oldin o‘quvchini guruhdan chiqaring.']);
            }

            if ((array_key_exists('region_id', $input) || array_key_exists('locality_id', $input))
                && array_key_exists('region_id', $input) !== array_key_exists('locality_id', $input)) {
                throw ValidationException::withMessages(['locality_id' => 'Viloyat va tuman maydonlarini birga yuboring.']);
            }
            $student->fill($input);
            $student->status ??= StudentStatus::Active;
            $student->is_active = $student->status === StudentStatus::Active;
            $student->save();

            return $student->load(['branch:id,name', 'group:id,name', 'province:id,name', 'locality:id,name']);
        });
    }

    public function archive(EducationCenter $center, User $user, int $id, bool $archive): Student
    {
        return DB::transaction(function () use ($center, $user, $id, $archive): Student {
            $student = $this->visible($center, $user)->lockForUpdate()->findOrFail($id);
            $student->update([
                'archived_at' => $archive ? ($student->archived_at ?? now()) : null,
                'is_active' => ! $archive && $student->status === StudentStatus::Active,
            ]);

            return $student->load(['branch:id,name', 'group:id,name', 'province:id,name', 'locality:id,name']);
        });
    }

    public function options(EducationCenter $center, User $user): array
    {
        return [
            'branches' => BranchScope::apply(Branch::query(), $center, $user, 'id')->orderBy('name')->get(['id', 'name']),
            'groups' => BranchScope::apply(StudentGroup::query(), $center, $user)->orderBy('name')->get(['id', 'name', 'branch_id']),
            'regions' => Region::query()->orderBy('name')->get(['id', 'name', 'region_id']),
        ];
    }

    public function statistics(EducationCenter $center, User $user, array $filters): array
    {
        $query = $this->visible($center, $user);
        if (isset($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        return [
            'statuses' => (clone $query)->whereNull('archived_at')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'archived' => (clone $query)->whereNotNull('archived_at')->count(),
            'unassigned' => (clone $query)->whereNull('archived_at')->whereNull('student_group_id')->count(),
            'branches' => $query->whereNull('archived_at')->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->pluck('total', 'branch_id'),
        ];
    }

    public function createGroup(EducationCenter $center, array $input): StudentGroup
    {
        try {
            return StudentGroup::query()->create(['center_id' => $center->id, ...$input]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu filialda shu nomdagi guruh mavjud.']);
        }
    }

    public function assign(EducationCenter $center, User $user, int $id, ?int $group): Student
    {
        return DB::transaction(function () use ($center, $user, $id, $group): Student {
            $student = $this->visible($center, $user)->lockForUpdate()->findOrFail($id);
            abort_if($student->archived_at !== null, 409, 'Avval o‘quvchini arxivdan qaytaring.');
            if ($group !== null && ! StudentGroup::query()->where('center_id', $center->id)->where('branch_id', $student->branch_id)->whereKey($group)->exists()) {
                throw ValidationException::withMessages(['group_id' => 'Guruh shu o‘quvchining filialiga tegishli bo‘lishi kerak.']);
            }

            $student->update(['student_group_id' => $group]);

            return $student->load(['branch:id,name', 'group:id,name', 'province:id,name', 'locality:id,name']);
        });
    }

    public function export(EducationCenter $center, User $user, array $filters): iterable
    {
        return $this->filtered($center, $user, $filters)->with(['branch:id,name', 'group:id,name'])->lazyById();
    }
}
