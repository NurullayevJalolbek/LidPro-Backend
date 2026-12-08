<?php

namespace Database\Seeders;

use App\Enums\CenterPermission;
use App\Enums\RoleType;
use App\Models\Company;
use App\Models\EducationCenter;
use App\Models\Region;
use App\Models\User;
use App\Services\Crm\CenterAccessContract;
use App\Services\Crm\CenterTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DemoCrmSeeder extends Seeder
{
    public function run(CenterAccessContract $access, CenterTeam $team, DefaultPositionSeeder $positions): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoCrmSeeder local va testing muhitlari uchun.');
        }

        $owner = User::query()->where('login', RoleType::Admin->value)->firstOrFail();

        $catalog = require __DIR__.'/data/demo-academy.php';

        DB::transaction(function () use ($owner, $access, $team, $positions, $catalog): void {
            $center = $owner->ownedCenters()->lockForUpdate()->sole();
            $positions->forCenter($center);
            $company = $this->company($center, $catalog['company']);
            $branchIds = $this->branches($center, $company, $catalog['branches']);

            $team->run($center, $owner, function () use ($center, $access, $company, $branchIds, $catalog): void {
                $roles = $this->roles($center);
                $positionIds = $center->positions()->pluck('id', 'name');

                foreach ($catalog['employees'] as $key => $person) {
                    $login = "lidpro-demo-{$center->id}-{$key}";
                    $profile = [
                        'name' => $person['name'],
                        'phone' => $person['phone'],
                        'hired_at' => $person['hired_at'],
                        'note' => $person['note'],
                        'avatar' => $this->image($key),
                    ];
                    $user = User::query()->where('login', $login)->lockForUpdate()->first();

                    if ($user !== null) {
                        $this->enrichEmployee($center, $user, $profile, $person['previous_name']);

                        continue;
                    }

                    $access->createMember($center, [
                        ...$profile,
                        'login' => $login,
                        'password' => Str::password(32),
                        'role_ids' => [$roles[$person['role']]],
                        'position_id' => $positionIds[$person['position']->value],
                        'company_ids' => [$company->id],
                        'branch_ids' => [$branchIds[$person['branch']]],
                        'permissions' => [],
                    ]);
                }
            });
        });
    }

    private function company(EducationCenter $center, array $data): Company
    {
        $company = $center->companies()->firstOrNew(['name' => 'LidPro Demo Akademiyasi']);
        $data['logo'] = $this->image('academy');

        if ($company->region_id === null && $company->locality_id === null
            && blank($company->region) && blank($company->district)) {
            $locality = Region::query()->where('code', '1726273')->first();
            if ($locality === null) {
                $this->call(RegionSeeder::class);
                $locality = Region::query()->where('code', '1726273')->sole();
            }

            $data['region_id'] = $locality->region_id;
            $data['locality_id'] = $locality->id;
        }

        $changes = $this->missing($company, $data);
        if ($company->address === 'Toshkent, demo asosiy ofis') {
            $changes['address'] = $data['address'];
            if ($company->latitude === 41.311081 && $company->longitude === 69.240562) {
                $changes['latitude'] = $data['latitude'];
                $changes['longitude'] = $data['longitude'];
            }
        }

        $company->fill($changes)->save();

        return $company;
    }

    private function branches(EducationCenter $center, Company $company, array $fixtures): array
    {
        $branchIds = [];
        foreach ($fixtures as $key => $data) {
            $name = $data['name'];
            $legacyDistrict = Str::before($name, ' filiali');
            $legacyName = $legacyDistrict.' demo filiali';
            $relation = $center->branches()->where('company_id', $company->id);
            $branch = (clone $relation)->where('name', $name)->first()
                ?? (clone $relation)->where('name', $legacyName)->first()
                ?? $center->branches()->make(['company_id' => $company->id]);
            $changes = $this->missing($branch, $data);
            if ($branch->name === $legacyName) {
                $changes['name'] = $name;
            }
            if ($branch->address === $legacyDistrict.' tumani') {
                $changes['address'] = $data['address'];
            }
            $branch->fill($changes)->save();
            $branchIds[$key] = $branch->id;
        }

        return $branchIds;
    }

    private function enrichEmployee(EducationCenter $center, User $user, array $profile, string $legacyName): void
    {
        if (! $user->canManageCredentialsFor($center)) {
            return;
        }

        $staff = $user->staffProfiles()->where('center_id', $center->id)->first();
        if ($staff === null) {
            return;
        }

        $changes = $this->missing($staff, $profile);
        if ($staff->name === $legacyName) {
            $changes['name'] = $profile['name'];
            if (blank($staff->note) && $staff->hired_at?->toDateString() === $staff->created_at?->toDateString()) {
                $changes['hired_at'] = $profile['hired_at'];
            }
        }
        $staff->fill($changes)->save();

        $account = $this->missing($user, ['phone' => $staff->phone]);
        if ($user->name === $legacyName) {
            $account['name'] = $staff->name;
        }
        $user->fill($account)->save();
    }

    private function missing(Model $record, array $data): array
    {
        return array_filter($data, fn (string $field): bool => blank($record->getAttribute($field)), ARRAY_FILTER_USE_KEY);
    }

    private function image(string $key): string
    {
        return 'data:image/png;base64,'.base64_encode(file_get_contents(__DIR__."/data/demo/{$key}.png"));
    }

    private function roles(EducationCenter $center): array
    {
        $roles = [];
        foreach ([
            'Menejer' => [CenterPermission::ViewBranches, CenterPermission::EditBranch],
            'Operator' => [CenterPermission::ViewBranches],
            'O‘qituvchi' => [CenterPermission::ViewBranches],
            'Buxgalter' => [CenterPermission::ViewBranches, CenterPermission::ViewCompanies],
            'Texnik xodim' => [CenterPermission::ViewBranches],
        ] as $name => $permissions) {
            $role = Role::query()->firstOrCreate(['center_id' => $center->id, 'guard_name' => 'web', 'name' => $name]);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(array_column($permissions, 'value'));
            }
            $roles[$name] = $role->id;
        }

        return $roles;
    }
}
