<?php

namespace Tests\Feature\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $this->getJson($path)->assertOk()->assertJsonMissingPath('data.0.passport_number');
        $this->getJson($path.'/'.$id)->assertOk()->assertJsonPath('data.passport_number', '0000012');
        $this->assertNotSame('0000012', DB::table('companies')->where('id', $id)->value('passport_number'));
        $this->putJson($path.'/'.$id, [...$input, 'is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson($this->path($other, '/companies/'.$id))->assertNotFound();

        $this->postJson($this->path($center, '/users/attach'), [
            ...$this->grants(), 'login' => $reader->login, 'permissions' => ['companies.view'],
        ])->assertOk();
        $this->login($reader);
        $this->getJson($path.'/'.$id)->assertOk()->assertJsonMissingPath('data.account_number');
        $this->putJson($path.'/'.$id, $input)->assertForbidden();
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
