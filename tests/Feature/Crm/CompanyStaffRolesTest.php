<?php

namespace Tests\Feature\Crm;

use App\Models\EducationCenter;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RegionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyStaffRolesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_company_crud_validates_fields_and_protects_private_details(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center($owner);
        $path = $this->path($center, '/companies');
        $this->getJson($path)->assertUnauthorized();

        $this->login($owner);
        $this->postJson($path, ['is_active' => true, 'tax_id' => 'bad'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'tax_id']);
        $input = [
            'name' => 'Future Academy', 'director_name' => 'Example Director', 'tax_id' => '012345678',
            'bank_code' => '00123', 'activity_code' => '85590', 'account_number' => '01234567890123456789',
            'passport_series' => 'AA', 'passport_number' => '0000012', 'is_active' => true,
        ];
        $id = $this->postJson($path, $input)->assertCreated()->assertJsonPath('data.bank_code', '00123')->json('data.id');
        $this->postJson($path, $input)->assertUnprocessable()->assertJsonValidationErrors('tax_id');
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.account_number_last4', '6789')
            ->assertJsonMissingPath('data.0.account_number')->assertJsonMissingPath('data.0.passport_number');
        $this->getJson($path.'/'.$id)->assertOk()->assertJsonPath('data.passport_number', '0000012');
        $this->assertNotSame('0000012', DB::table('companies')->where('id', $id)->value('passport_number'));
        $this->putJson($path.'/'.$id, [...$input, 'is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson($this->path($other, '/companies/'.$id))->assertNotFound();

        $this->postJson($this->path($center, '/users/attach'), [
            ...$this->grants(), 'login' => $reader->login, 'permissions' => ['companies.view'],
        ])->assertOk();
        $this->login($reader);
        $this->getJson($path)->assertOk()->assertJsonMissingPath('data.0.account_number_last4');
        $this->getJson($path.'/'.$id)->assertOk()->assertJsonMissingPath('data.account_number');
        $this->getJson($path.'/locations')->assertForbidden();
        $this->putJson($path.'/'.$id, $input)->assertForbidden();
    }

    public function test_company_logo_supports_upload_preview_and_removal(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $this->login($owner);
        $path = $this->path($center, '/companies');
        $input = ['name' => 'Academy', 'is_active' => true];
        $logo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a3ioAAAAASUVORK5CYII=';

        $this->postJson($path, [...$input, 'logo' => 'data:image/svg+xml;base64,AAAA'])
            ->assertUnprocessable()->assertJsonValidationErrors('logo');
        $id = $this->postJson($path, [...$input, 'logo' => $logo])
            ->assertCreated()->assertJsonPath('data.logo', $logo)->json('data.id');
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.logo', $logo);
        $this->putJson($path.'/'.$id, $input)->assertOk()->assertJsonPath('data.logo', $logo);
        $this->putJson($path.'/'.$id, [...$input, 'logo' => null])->assertOk()->assertJsonPath('data.logo', null);
    }

    public function test_reserved_roles_are_hidden_and_cannot_be_created_or_assigned(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $role = Role::query()->create([
            'center_id' => $center->id, 'guard_name' => 'web', 'name' => 'ADMIN',
        ]);
        $this->login($owner);
        $path = $this->path($center, '');

        $this->getJson($path.'/access')->assertOk()->assertJsonCount(0, 'data.roles');
        $this->postJson($path.'/roles', ['name' => ' Super Admin ', 'permissions' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson($path.'/users', [
            ...$this->grants(), 'role_ids' => [$role->id], 'name' => 'Staff', 'login' => 'staff-role', 'password' => 'test-role-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('role_ids.0');
    }

    public function test_company_office_coordinates_are_optional_and_validated_as_a_pair(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $this->login($owner);
        $path = $this->path($center, '/companies');
        $input = ['name' => 'Head office', 'is_active' => true, 'latitude' => 41.311081, 'longitude' => 69.240562];

        $this->postJson($path, [...$input, 'latitude' => 91, 'longitude' => '-181'])
            ->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude']);
        $id = $this->postJson($path, $input)->assertCreated()
            ->assertJsonPath('data.latitude', 41.311081)->assertJsonPath('data.longitude', 69.240562)->json('data.id');
        $base = ['name' => 'Head office', 'is_active' => true];
        $this->putJson("$path/$id", [...$base, 'latitude' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $this->getJson("$path/$id")->assertOk()->assertJsonPath('data.latitude', 41.311081);
        $this->putJson("$path/$id", [...$base, 'latitude' => null, 'longitude' => null])
            ->assertOk()->assertJsonPath('data.latitude', null)->assertJsonPath('data.longitude', null);
    }

    public function test_company_addresses_use_the_selected_region_hierarchy(): void
    {
        $this->seed(RegionSeeder::class);
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $path = $this->path($center, '/companies');
        $this->getJson($path.'/locations')->assertUnauthorized();
        $this->login($owner);
        $regions = Region::query()->pluck('id', 'code');
        $namangan = $regions['1714'];
        $urbanDistrict = $regions['1714401367'];

        $this->getJson($path.'/locations')->assertOk()->assertJsonCount(310, 'data');
        $input = ['name' => 'Academy', 'is_active' => true, 'region_id' => $namangan, 'locality_id' => $urbanDistrict];
        $id = $this->postJson($path, $input)->assertCreated()
            ->assertJsonPath('data.district', 'Yangi Namangan tumani')->json('data.id');
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.region', 'Namangan viloyati');
        $this->putJson($path.'/'.$id, [...$input, 'region_id' => $regions['1718']])
            ->assertUnprocessable()->assertJsonValidationErrors('locality_id');
        $this->putJson($path.'/'.$id, [...$input, 'region_id' => $urbanDistrict])
            ->assertUnprocessable()->assertJsonValidationErrors('region_id');
        $this->putJson($path.'/'.$id, ['name' => 'Academy', 'is_active' => true, 'region_id' => $namangan])
            ->assertUnprocessable()->assertJsonValidationErrors('locality_id');
        $this->putJson($path.'/'.$id, ['name' => 'Academy', 'is_active' => true, 'region_id' => null, 'locality_id' => null])
            ->assertOk()->assertJsonPath('data.region', null)->assertJsonPath('data.district', null);
    }

    public function test_unused_role_can_be_deleted_and_assigned_role_is_protected(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $staff = User::factory()->create();
        $this->login($owner);
        $path = $this->path($center, '/roles');

        $role = $this->postJson($path, ['name' => 'Reception', 'permissions' => ['companies.view']])->assertCreated()->json('data.id');
        $this->postJson($this->path($center, '/users/attach'), [
            ...$this->grants(), 'login' => $staff->login, 'role_ids' => [$role],
        ])->assertOk();
        $this->deleteJson($path.'/'.$role)->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->putJson($this->path($center, '/users/'.$staff->id), $this->grants())->assertOk();
        $this->deleteJson($path.'/'.$role)->assertOk();
        $this->deleteJson($path.'/'.$role)->assertNotFound();
    }

    private function grants(): array
    {
        return ['role_ids' => [], 'branch_ids' => [], 'permissions' => []];
    }

    private function center(User $owner): EducationCenter
    {
        return EducationCenter::query()->create(['name' => 'Test center', 'owner_user_id' => $owner->id, 'is_active' => true]);
    }

    private function path(EducationCenter $center, string $suffix): string
    {
        return '/api/v1/centers/'.$center->id.$suffix;
    }

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('company-staff-feature')->plainTextToken);
    }
}
