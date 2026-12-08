<?php

namespace Tests\Feature\Crm;

use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employee_profile_and_status_are_center_scoped(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $first = $this->center($owner);
        $second = $this->center($owner);
        $this->login($owner);
        $company = $first->companies()->create(['name' => 'First legal entity']);
        $foreign = $second->companies()->create(['name' => 'Other entity']);
        $attach = $this->path($first, '/users/attach');

        $this->postJson($attach, [...$this->grants(), 'login' => $staff->login, 'company_ids' => [$foreign->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('company_ids.0');
        $this->postJson($attach, [
            ...$this->grants(), 'login' => $staff->login, 'name' => 'Center display name', 'company_ids' => [$company->id],
            'position' => 'Mentor', 'hired_at' => '2026-01-02', 'note' => 'Weekend schedule',
        ])->assertOk()->assertJsonPath('data.position', 'Mentor')->assertJsonPath('data.company_ids', [$company->id])
            ->assertJsonPath('data.can_manage_credentials', false);
        $this->postJson($attach, [...$this->grants(), 'login' => $staff->login, 'company_ids' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('login');
        $this->getJson($this->path($first, '/access'))->assertOk()
            ->assertJsonPath('data.members.0.company_ids', [$company->id]);
        $this->postJson($this->path($second, '/users/attach'), [
            ...$this->grants(), 'login' => $staff->login, 'permissions' => ['center.view'],
        ])->assertOk();

        $this->putJson($this->path($first, '/users/'.$staff->id), [
            ...$this->grants(), 'login' => 'cannot-change-shared-login',
        ])->assertForbidden();
        $this->putJson($this->path($first, '/users/'.$staff->id), [
            ...$this->grants(), 'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson($this->path($second, '/access'))->assertOk()
            ->assertJsonPath('data.members.0.name', $staff->name)
            ->assertJsonPath('data.members.0.is_active', true);
        $this->login($staff);
        $this->getJson($this->path($first, ''))->assertForbidden();
        $this->getJson($this->path($second, ''))->assertOk();
    }

    public function test_owner_can_edit_a_managed_employee_and_replace_their_password(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $path = $this->path($center, '/users');
        $this->postJson($path, [])->assertUnauthorized();
        $this->login($owner);
        $new = [
            ...$this->grants(), 'name' => 'New Employee', 'login' => 'new-employee',
            'password' => 'initial-password', 'hired_at' => '2026-01-02',
        ];
        $this->postJson($path, [...$new, 'avatar' => 'data:image/svg+xml;base64,AAAA'])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $avatar = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a3ioAAAAASUVORK5CYII=';
        $employeeId = $this->postJson($path, [...$new, 'avatar' => $avatar])->assertCreated()
            ->assertJsonPath('data.can_manage_credentials', true)
            ->assertJsonPath('data.avatar', $avatar)->json('data.id');
        $employee = User::query()->findOrFail($employeeId);
        $oldToken = $employee->createToken('old');
        $this->putJson($path.'/'.$employeeId, [
            ...$this->grants(), 'login' => 'updated-employee', 'password' => 'replaced-password',
            'avatar' => null, 'phone' => '+998901234567', 'note' => 'New note',
        ])->assertOk()->assertJsonPath('data.login', 'updated-employee')
            ->assertJsonPath('data.note', 'New note')->assertJsonPath('data.avatar', null);
        $this->assertModelMissing($oldToken->accessToken);
        $this->postJson('/api/v1/auth/login', ['username' => 'updated-employee', 'password' => 'replaced-password'])
            ->assertOk();
    }

    public function test_new_employee_can_be_assigned_to_multiple_companies_in_the_same_center(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center($owner);
        $first = $center->companies()->create(['name' => 'First company']);
        $second = $center->companies()->create(['name' => 'Second company']);
        $foreign = $other->companies()->create(['name' => 'Foreign company']);
        $path = $this->path($center, '/users');
        $this->login($owner);

        $employee = [
            ...$this->grants(), 'name' => 'Test Employee', 'login' => 'test-employee', 'password' => 'fixture-password',
        ];
        $this->postJson($path, [...$employee, 'company_ids' => [$first->id, $foreign->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('company_ids.1');

        $id = $this->postJson($path, [...$employee, 'company_ids' => [$first->id, $second->id]])
            ->assertCreated()->assertJsonCount(2, 'data.company_ids')->json('data.id');
        $directory = $this->getJson($this->path($center, '/access'))->assertOk()
            ->assertJsonCount(2, 'data.companies')->json('data.members.0.company_ids');
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $directory);

        $this->putJson($path.'/'.$id, [...$this->grants(), 'company_ids' => [$second->id]])
            ->assertOk()->assertJsonPath('data.company_ids', [$second->id]);
    }

    public function test_owner_can_remove_an_employee_created_only_for_this_center(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $company = $center->companies()->create(['name' => 'Academy']);
        $branch = $center->branches()->create(['name' => 'Central', 'address' => 'Center street', 'is_active' => true]);
        $path = $this->path($center, '/users');
        $this->login($owner);
        $id = $this->postJson($path, [
            ...$this->grants(), 'name' => 'Employee', 'login' => 'temporary-employee', 'password' => 'fixture-password',
            'company_ids' => [$company->id], 'branch_ids' => [$branch->id], 'permissions' => ['center.view'],
        ])->assertCreated()->json('data.id');

        $employee = User::query()->findOrFail($id);
        $staffId = $employee->staffProfiles()->firstOrFail()->id;
        $token = $employee->createToken('employee')->accessToken;
        $this->deleteJson($path.'/'.$id)->assertOk()->assertJsonPath('data', null);
        $this->assertModelMissing($employee);
        $this->assertModelMissing($token);
        $this->assertDatabaseMissing('staff', ['id' => $staffId]);
        $this->assertDatabaseMissing('company_staff', ['staff_id' => $staffId]);
        $this->assertDatabaseMissing('center_users', ['center_id' => $center->id, 'user_id' => $id]);
        $this->assertDatabaseMissing('branch_users', ['center_id' => $center->id, 'user_id' => $id]);
        $this->assertDatabaseMissing('model_has_permissions', ['center_id' => $center->id, 'model_id' => $id]);
        $this->getJson($this->path($center, '/access'))->assertOk()->assertJsonCount(0, 'data.members');
        $this->deleteJson($path.'/'.$id)->assertNotFound();
    }

    public function test_employee_removal_is_authorized_and_preserves_other_centers(): void
    {
        $owner = User::factory()->create();
        $employee = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center($owner);
        $path = $this->path($center, '/users/'.$employee->id);

        $this->deleteJson($path)->assertUnauthorized();
        $this->login($owner);
        $this->deleteJson($path)->assertNotFound();
        $this->deleteJson($this->path($center, '/users/'.$owner->id))->assertForbidden();

        foreach ([$center, $other] as $team) {
            $role = $this->postJson($this->path($team, '/roles'), [
                'name' => 'Reception', 'permissions' => ['center.view'],
            ])->assertCreated()->json('data.id');
            $this->postJson($this->path($team, '/users/attach'), [
                ...$this->grants(), 'login' => $employee->login, 'role_ids' => [$role], 'permissions' => ['center.view'],
            ])->assertOk();
        }

        $this->login($employee);
        $this->deleteJson($path)->assertForbidden();
        $this->login($owner);
        $this->deleteJson($path)->assertOk()->assertJsonPath('data', null);
        $this->assertModelExists($employee);
        $this->assertDatabaseMissing('model_has_roles', ['center_id' => $center->id, 'model_id' => $employee->id]);
        $this->assertDatabaseHas('model_has_roles', ['center_id' => $other->id, 'model_id' => $employee->id]);
        $this->assertDatabaseHas('model_has_permissions', ['center_id' => $other->id, 'model_id' => $employee->id]);
        $this->assertDatabaseHas('staff', ['center_id' => $other->id, 'user_id' => $employee->id]);
        $this->login($employee);
        $this->getJson($this->path($center, ''))->assertForbidden();
        $this->getJson($this->path($other, ''))->assertOk();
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
        $this->withToken($user->createToken('employee-management-feature')->plainTextToken);
    }
}
