<?php

namespace Tests\Feature\Crm;

use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\CenterUser;
use App\Models\EducationCenter;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CenterManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_can_read_and_edit_only_their_center(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner, 'My center');
        $other = $this->center(User::factory()->create(), 'Other center');

        $this->getJson('/api/v1/centers')->assertUnauthorized();

        $this->signIn($owner);
        $this->getJson('/api/v1/centers')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $center->id);
        $this->getJson($this->url($center))->assertOk()->assertJsonPath('data.owner_user_id', $owner->id);
        $this->putJson($this->url($center), ['name' => '', 'phone' => null])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson($this->url($center), ['name' => 'Updated', 'phone' => '+998901234567', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.name', 'Updated')->assertJsonPath('data.is_active', false);
        $this->getJson($this->url($other))->assertForbidden();
        $this->getJson('/api/v1/centers/999999')->assertNotFound();
        $this->assertDatabaseHas('education_centers', ['id' => $center->id, 'name' => 'Updated']);
    }

    public function test_owner_can_create_edit_and_deactivate_branches(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center(User::factory()->create());
        $outside = $this->branch($other);
        $company = $center->companies()->create(['name' => 'Head office']);
        $foreign = $other->companies()->create(['name' => 'Foreign office']);
        $this->getJson($this->url($center, '/branches/company-options'))->assertUnauthorized();
        $this->signIn($owner);
        $this->getJson($this->url($center, '/branches/company-options'))->assertOk()
            ->assertExactJson(['data' => [['id' => $company->id, 'name' => 'Head office', 'is_active' => true]]]);

        $base = ['name' => 'New', 'address' => 'Example street', 'phone' => null];
        $this->postJson($this->url($center, '/branches'), $base)->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->postJson($this->url($center, '/branches'), [...$base, 'company_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->postJson($this->url($center, '/branches'), [...$base, 'company_id' => $company->id, 'latitude' => 39.66])
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');

        $this->postJson($this->url($center, '/branches'), ['name' => 'Front'])->assertUnprocessable()->assertJsonValidationErrors('address');
        $response = $this->postJson($this->url($center, '/branches'), [
            ...$base, 'center_id' => $other->id, 'company_id' => $company->id, 'latitude' => 39.66, 'longitude' => 66.97,
        ])->assertCreated()->assertJsonPath('data.center_id', $center->id)->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.company_id', $company->id)->assertJsonPath('data.company_name', $company->name)
            ->assertJsonPath('data.latitude', 39.66)->assertJsonPath('data.longitude', 66.97);
        $id = $response->json('data.id');
        $this->putJson($this->url($center, '/branches/'.$id), ['name' => 'New name', 'address' => 'Example street', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson($this->url($center, '/branches'))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.company_name', $company->name)->assertJsonPath('data.0.longitude', 66.97);
        $this->putJson($this->url($center, '/branches/'.$id), [...$base, 'company_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('company_id');
        $this->assertThrows(fn () => $center->branches()->create([...$base, 'company_id' => $foreign->id]), QueryException::class);
        $this->putJson($this->url($center, '/branches/'.$outside->id), ['name' => 'Wrong', 'address' => 'Wrong'])->assertNotFound();
    }

    public function test_employee_permissions_and_branch_assignments_do_not_cross_teams(): void
    {
        $owner = User::factory()->create();
        $employee = User::factory()->create();
        $first = $this->center($owner, 'First');
        $second = $this->center($owner, 'Second');
        $visible = $this->branch($first);
        $hidden = $this->branch($first);
        $otherBranch = $this->branch($second);

        $this->signIn($owner);
        $role = $this->postJson($this->url($first, '/roles'), [
            'name' => 'Operator', 'permissions' => ['branches.view', 'branches.update'],
        ])->assertCreated()->json('data.id');
        $this->postJson($this->url($second, '/roles'), ['name' => 'Operator', 'permissions' => ['center.view']])->assertCreated();
        $this->postJson($this->url($first, '/users/attach'), [
            'login' => $employee->login, 'role_ids' => [$role], 'permissions' => [], 'branch_ids' => [$visible->id],
        ])->assertSuccessful();
        $this->postJson($this->url($second, '/users/attach'), [
            'login' => $employee->login, 'role_ids' => [], 'permissions' => ['center.view'], 'branch_ids' => [$otherBranch->id],
        ])->assertSuccessful();

        $this->signIn($employee);
        $this->getJson('/api/v1/centers')->assertOk()->assertJsonPath('data.0.permissions', ['branches.view', 'branches.update'])
            ->assertJsonPath('data.1.permissions', ['center.view']);
        $this->getJson($this->url($first, '/branches'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id);
        $this->putJson($this->url($first, '/branches/'.$visible->id), ['name' => 'Allowed', 'address' => 'Address'])->assertOk();
        $this->putJson($this->url($first, '/branches/'.$hidden->id), ['name' => 'Denied', 'address' => 'Address'])->assertNotFound();
        $this->putJson($this->url($first, '/branches/'.$visible->id), ['name' => 'Allowed', 'address' => 'Address', 'is_active' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->postJson($this->url($first, '/branches'), ['name' => 'New', 'address' => 'Address'])->assertForbidden();
        $this->getJson($this->url($first, '/access'))->assertForbidden();
        $this->getJson($this->url($second, '/branches'))->assertForbidden();
        $this->getJson($this->url($second, '/branches/company-options'))->assertForbidden();
        $this->getJson($this->url($second))->assertOk();
        $this->assertNull(getPermissionsTeamId());
    }

    public function test_settings_counts_follow_member_and_branch_visibility(): void
    {
        $owner = User::factory()->create();
        $employee = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center(User::factory()->create());
        $assigned = $this->branch($center);
        $this->branch($center);
        $this->branch($other);
        $path = $this->url($center, '/settings-counts');

        $this->getJson($path)->assertUnauthorized();
        $this->signIn($owner);
        $this->postJson($this->url($center, '/users/attach'), [
            'login' => $employee->login, 'role_ids' => [], 'permissions' => ['branches.view'], 'branch_ids' => [$assigned->id],
        ])->assertOk();
        $this->getJson($path)->assertOk()->assertExactJson(['data' => ['members' => 1, 'branches' => 2]]);
        $this->getJson($this->url($other, '/settings-counts'))->assertForbidden();
        $this->getJson('/api/v1/centers/999999/settings-counts')->assertNotFound();

        $this->signIn($employee);
        $this->getJson($path)->assertOk()->assertExactJson(['data' => ['members' => null, 'branches' => 1]]);
        $assigned->update(['is_active' => false]);
        $this->getJson($path)->assertOk()->assertExactJson(['data' => ['members' => null, 'branches' => 0]]);
    }

    public function test_owner_can_create_users_and_edit_grants_but_cannot_assign_foreign_roles_or_branches(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner, 'Local');
        $other = $this->center($owner, 'Remote');
        $branch = $this->branch($center);
        $foreignBranch = $this->branch($other);

        $this->signIn($owner);
        $role = $this->postJson($this->url($center, '/roles'), ['name' => 'Advisor', 'permissions' => ['center.view']])
            ->assertCreated()->json('data.id');
        $this->postJson($this->url($center, '/roles'), ['name' => 'Advisor', 'permissions' => []])->assertUnprocessable();
        $foreignRole = $this->postJson($this->url($other, '/roles'), ['name' => 'Advisor', 'permissions' => []])->assertCreated()->json('data.id');
        $this->putJson($this->url($center, '/roles/'.$foreignRole), ['name' => 'Advisor', 'permissions' => []])->assertNotFound();
        $this->putJson($this->url($center, '/roles/'.$role), ['name' => 'Advisor', 'permissions' => ['branches.view']])
            ->assertOk()->assertJsonPath('data.permissions', ['branches.view']);

        $input = ['name' => 'Employee', 'login' => 'New_staff', 'password' => 'test-user-password',
            'phone' => '+998901234567', 'role_ids' => [$role], 'permissions' => ['center.view'], 'branch_ids' => [$branch->id]];
        $this->postJson($this->url($center, '/users'), [...$input, 'role_ids' => [$foreignRole], 'branch_ids' => [$foreignBranch->id]])
            ->assertUnprocessable()->assertJsonValidationErrors(['role_ids.0', 'branch_ids.0']);
        $this->postJson($this->url($center, '/users'), [...$input, 'permissions' => ['access.manage']])
            ->assertUnprocessable()->assertJsonValidationErrors('permissions.0');

        $id = $this->postJson($this->url($center, '/users'), $input)->assertSuccessful()->assertJsonPath('data.login', 'new_staff')->assertJsonPath('data.is_active', true)->json('data.id');
        $this->putJson($this->url($center, '/users/'.$id), ['role_ids' => [], 'permissions' => ['branches.view'], 'branch_ids' => [$branch->id]])
            ->assertOk()->assertJsonPath('data.role_ids', []);
        $this->getJson($this->url($center, '/access'))->assertOk()->assertJsonPath('data.owner.id', $owner->id)
            ->assertJsonPath('data.members.0.permissions', ['branches.view'])->assertJsonPath('data.members.0.branch_ids', [$branch->id]);
        $this->putJson($this->url($other, '/users/'.$id), ['role_ids' => [], 'permissions' => [], 'branch_ids' => []])->assertNotFound();
    }

    public function test_database_rejects_mismatched_student_and_branch_membership_centers(): void
    {
        $user = User::factory()->create();
        $first = $this->center($user);
        $second = $this->center($user);
        $branch = $this->branch($second);
        CenterUser::query()->create(['center_id' => $first->id, 'user_id' => $user->id]);

        $this->assertThrows(fn () => BranchUser::query()->create([
            'center_id' => $first->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
        ]), QueryException::class);
        $this->assertThrows(fn () => Student::query()->create([
            'center_id' => $first->id, 'branch_id' => $branch->id, 'first_name' => 'First', 'last_name' => 'Last', 'phone' => '12345',
        ]), QueryException::class);
    }

    public function test_inactive_users_cannot_sign_in_or_use_previously_issued_tokens(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $this->signIn($owner);
        $owner->forceFill(['is_active' => false])->save();

        $this->getJson($this->url($center))->assertForbidden();
        $this->postJson('/api/v1/auth/login', ['login' => $owner->login, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
    }

    private function center(User $owner, string $name = 'Center'): EducationCenter
    {
        return EducationCenter::query()->create(['owner_user_id' => $owner->id, 'name' => $name, 'is_active' => true]);
    }

    private function branch(EducationCenter $center): Branch
    {
        return $center->branches()->create(['name' => 'Branch', 'address' => 'Address']);
    }

    private function url(EducationCenter $center, string $suffix = ''): string
    {
        return '/api/v1/centers/'.$center->id.$suffix;
    }

    private function signIn(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('feature')->plainTextToken);
    }
}
