<?php

namespace App\Services\Crm;

use App\Enums\CenterPermission;
use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\User;
use App\Scopes\BranchScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class CenterService implements CenterContract
{
    public function __construct(private CenterTeam $team) {}

    public function available(User $user): Collection
    {
        return EducationCenter::query()->accessibleTo($user)->orderBy('name')->orderBy('id')->get()
            ->map(function (EducationCenter $center) use ($user): array {
                $permissions = $this->team->run($center, $user, function () use ($center, $user): array {
                    $gate = Gate::forUser($user);

                    return array_values(array_map(
                        fn (CenterPermission $permission) => $permission->value,
                        array_filter(CenterPermission::cases(), fn (CenterPermission $permission) => $gate->allows('access', [$center, $permission])),
                    ));
                });

                return ['id' => $center->id, 'name' => $center->name, 'permissions' => $permissions];
            });
    }

    public function settingsCounts(EducationCenter $center, User $user): array
    {
        $gate = Gate::forUser($user);

        return [
            'members' => $gate->allows('access', [$center, CenterPermission::ManageAccess])
                ? $center->members()->where('users.id', '!=', $center->owner_user_id)->count()
                : null,
            'branches' => $gate->allows('access', [$center, CenterPermission::ViewBranches])
                ? BranchScope::apply(Branch::query(), $center, $user, 'id')->count()
                : null,
        ];
    }

    public function update(EducationCenter $center, array $attributes): EducationCenter
    {
        $center->update($attributes);

        return $center;
    }
}
