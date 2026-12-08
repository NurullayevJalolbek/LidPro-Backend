<?php

namespace App\Services\Crm;

use App\Enums\CenterPermission;
use App\Enums\RoleType;
use App\Models\BranchUser;
use App\Models\CenterUser;
use App\Models\EducationCenter;
use App\Models\Staff;
use App\Models\User;
use App\Scopes\AssignableCenterRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CenterAccessService implements CenterAccessContract
{
    public function directory(EducationCenter $center): array
    {
        return [
            'owner' => $center->owner,
            'members' => $center->members()->where('users.id', '!=', $center->owner_user_id)
                ->with([
                    'roles', 'permissions',
                    'branchAssignments' => fn ($query) => $query->where('center_id', $center->id),
                    'staffProfiles' => fn ($query) => $query->where('center_id', $center->id)->with('companies:id', 'positionRecord:id,name'),
                ])->withExists([
                    'ownedCenters',
                    'centerMemberships as other_center_memberships_exists' => fn ($query) => $query->where('center_id', '!=', $center->id),
                ])
                ->orderBy('users.name')->orderBy('users.id')->get(),
            'roles' => AssignableCenterRole::apply(Role::query())
                ->where('center_id', $center->id)->where('guard_name', 'web')->with('permissions')->orderBy('name')->get(),
            'positions' => $center->positions()->orderBy('name')->get(['id', 'name']),
            'companies' => $center->companies()->orderBy('name')->get(['id', 'name', 'is_active']),
            'branches' => $center->branches()->orderBy('name')->get(),
            'permissions' => array_values(array_map(fn (CenterPermission $permission) => $permission->value, array_filter(
                CenterPermission::cases(),
                fn (CenterPermission $permission): bool => $permission->isDelegable(),
            ))),
        ];
    }

    public function createMember(EducationCenter $center, array $input): User
    {
        try {
            return DB::transaction(function () use ($center, $input): User {
                $user = User::query()->create([
                    ...Arr::only($input, ['login', 'name', 'phone', 'password']),
                    'email' => Str::uuid().'@users.lidpro.invalid',
                ])->refresh();

                return $this->assign($center, $user, $input, managesCredentials: true);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['login' => 'Bu login band.']);
        }
    }

    public function attachMember(EducationCenter $center, array $input): User
    {
        return DB::transaction(function () use ($center, $input): User {
            $user = User::query()->where('login', $input['login'])->lockForUpdate()->firstOrFail();
            if ($center->members()->whereKey($user->id)->exists()) {
                throw ValidationException::withMessages(['login' => 'Bu xodim markazga allaqachon biriktirilgan.']);
            }

            return $this->assign($center, $user, $input);
        });
    }

    public function updateMember(EducationCenter $center, int $id, array $input): User
    {
        try {
            return DB::transaction(function () use ($center, $id, $input): User {
                $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
                $center->members()->whereKey($id)->firstOrFail();
                $credentials = Arr::only($input, ['login', 'password']);
                if ($credentials !== []) {
                    abort_unless($user->canManageCredentialsFor($center), 403);
                    $user->update($credentials);
                    if (array_key_exists('password', $credentials)) {
                        $user->tokens()->delete();
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                }

                return $this->assign($center, $user, $input);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['login' => 'Bu login band.']);
        }
    }

    public function deleteMember(EducationCenter $center, int $id): void
    {
        DB::transaction(function () use ($center, $id): void {
            abort_if((int) $center->owner_user_id === $id, 403);
            $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $membership = $user->centerMemberships()->where('center_id', $center->id)->firstOrFail();
            abort_if($user->role_slug === RoleType::SuperAdmin, 403);

            $deleteAccount = $user->canManageCredentialsFor($center)
                && ! $user->staffProfiles()->where('center_id', '!=', $center->id)->exists();

            $user->syncRoles([]);
            $user->syncPermissions([]);
            $user->staffProfiles()->where('center_id', $center->id)->delete();
            $membership->delete();

            if ($deleteAccount) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->delete();
            }
        });
    }

    public function deleteRole(EducationCenter $center, int $id): void
    {
        DB::transaction(function () use ($center, $id): void {
            $role = Role::query()->where('center_id', $center->id)->where('guard_name', 'web')->lockForUpdate()->findOrFail($id);
            if ($role->users()->exists()) {
                throw ValidationException::withMessages(['role' => 'Rol biriktirilgan. Avval uni xodimlardan olib tashlang.']);
            }

            $role->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function saveRole(EducationCenter $center, array $input, ?Role $role = null): Role
    {
        try {
            $saved = DB::transaction(function () use ($center, $input, $role): Role {
                if ($role === null) {
                    $role = Role::query()->create(['center_id' => $center->id, 'guard_name' => 'web', 'name' => $input['name']]);
                } else {
                    $role->name = $input['name'];
                    $role->save();
                }

                $role->syncPermissions($input['permissions']);

                return $role->load('permissions');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu nomdagi rol mavjud.']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $saved;
    }

    private function assign(EducationCenter $center, User $user, array $input, bool $managesCredentials = false): User
    {
        abort_if($center->isOwnedBy($user) || $user->role_slug !== null, 403);

        $membership = CenterUser::query()->firstOrCreate(
            ['center_id' => $center->id, 'user_id' => $user->id],
            ['manages_credentials' => $managesCredentials],
        );
        if (array_key_exists('is_active', $input)) {
            $membership->update(['is_active' => $input['is_active']]);
        }

        $staff = Staff::query()->firstOrNew(['center_id' => $center->id, 'user_id' => $user->id]);
        if (! $staff->exists) {
            $staff->fill([
                'name' => $user->name, 'phone' => $user->phone ?? '', 'position' => 'Xodim',
                'hired_at' => today(), 'is_active' => $membership->is_active ?? true,
            ]);
        }
        $profile = Arr::only($input, ['name', 'phone', 'position', 'hired_at', 'note', 'avatar', 'is_active']);
        if (array_key_exists('phone', $profile) && $profile['phone'] === null) {
            $profile['phone'] = '';
        }
        if (array_key_exists('position_id', $input)) {
            $profile['position_id'] = $input['position_id'];
            if ($input['position_id'] !== null) {
                $position = $center->positions()->whereKey($input['position_id'])->sharedLock()->first();
                if ($position === null) {
                    throw ValidationException::withMessages(['position_id' => 'Tanlangan lavozim topilmadi.']);
                }
                $profile['position'] = $position->name;
            } elseif ($staff->position_id !== null) {
                $profile['position'] ??= 'Xodim';
            }
        } elseif (array_key_exists('position', $input)) {
            $profile['position_id'] = null;
        }
        $staff->fill($profile)->save();
        if (array_key_exists('company_ids', $input)) {
            $staff->companies()->syncWithPivotValues($input['company_ids'], ['center_id' => $center->id]);
        }

        /** @var Collection<int, Role> $roles */
        $roles = AssignableCenterRole::apply(Role::query())
            ->where('center_id', $center->id)->where('guard_name', 'web')->whereKey($input['role_ids'])->orderBy('id')->sharedLock()->get();
        abort_if($roles->count() !== count($input['role_ids']), 422, 'Rollardan biri bu markazga tegishli emas.');
        $user->syncRoles($roles);
        $user->syncPermissions($input['permissions']);

        $assignments = BranchUser::query()->where('center_id', $center->id)->where('user_id', $user->id);
        (clone $assignments)->whereNotIn('branch_id', $input['branch_ids'])->delete();

        foreach ($input['branch_ids'] as $branch) {
            BranchUser::query()->firstOrCreate(['center_id' => $center->id, 'user_id' => $user->id, 'branch_id' => $branch]);
        }

        return $user->setRelation('branchAssignments', $assignments->get())
            ->setRelation('staffProfiles', new Collection([$staff->load('companies:id', 'positionRecord:id,name')]))
            ->load('roles', 'permissions');
    }
}
