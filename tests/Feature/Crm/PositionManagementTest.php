<?php

namespace Tests\Feature\Crm;

use App\Enums\PositionType;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_position_directory_requires_owner_access_and_is_scoped_to_the_center(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $other = $this->center($owner);
        $path = "/api/v1/centers/{$center->id}/positions";
        $input = ['name' => 'Mentor', 'type' => PositionType::Teacher->value];

        $this->getJson($path)->assertUnauthorized();
        $member = User::factory()->create();
        $center->members()->attach($member);
        $this->login($member);
        $this->getJson($path)->assertForbidden();
        $this->postJson($path, $input)->assertForbidden();

        $this->login($owner);
        $this->postJson($path, ['type' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type']);
        $id = $this->postJson($path, $input)->assertCreated()->assertJsonPath('data.staff_count', 0)
            ->assertJsonStructure(['data' => ['id', 'name', 'type', 'staff_count', 'created_at']])->json('data.id');
        $this->postJson($path, $input)->assertUnprocessable()->assertJsonValidationErrors('name');
        $otherPath = "/api/v1/centers/{$other->id}/positions";
        $this->getJson($otherPath)->assertOk()->assertJsonCount(0, 'data');
        $this->putJson("$otherPath/$id", $input)->assertNotFound();
        $this->deleteJson("$otherPath/$id")->assertNotFound();
        $this->postJson($otherPath, $input)->assertCreated();
        $this->putJson("$path/$id", $input)->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    }

    public function test_staff_assignment_counts_and_protects_the_position_until_unlinked(): void
    {
        $owner = User::factory()->create();
        $center = $this->center($owner);
        $foreign = $this->center($owner)->positions()->create(['name' => 'Foreign', 'type' => PositionType::Technical]);
        $position = $center->positions()->create(['name' => 'Mentor', 'type' => PositionType::Teacher]);
        $base = "/api/v1/centers/{$center->id}";
        $grants = ['role_ids' => [], 'permissions' => [], 'branch_ids' => []];
        $payload = [...$grants, 'name' => 'Staff', 'login' => 'new-staff', 'password' => 'fixture-password'];
        $this->login($owner);

        $this->postJson("$base/users", [...$payload, 'position_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('position_id');
        $member = $this->postJson("$base/users", [...$payload, 'position_id' => $position->id])
            ->assertCreated()->assertJsonPath('data.position_id', $position->id)->assertJsonPath('data.position', 'Mentor')->json('data.id');

        $path = "$base/positions/{$position->id}";
        $this->putJson($path, ['name' => 'Senior mentor', 'type' => PositionType::Teacher->value])
            ->assertOk()->assertJsonPath('data.staff_count', 1);
        $this->getJson("$base/access")->assertOk()->assertJsonPath('data.members.0.position', 'Senior mentor')
            ->assertJsonPath('data.positions.0.id', $position->id);
        $this->deleteJson($path)->assertUnprocessable()->assertJsonValidationErrors('position');
        $this->putJson("$base/users/$member", [...$grants, 'position_id' => null])->assertOk()->assertJsonPath('data.position_id', null);
        $this->deleteJson($path)->assertOk()->assertJsonPath('data', null);
        $this->deleteJson($path)->assertNotFound();
    }

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('position-management-feature')->plainTextToken);
    }

    private function center(User $owner): EducationCenter
    {
        return EducationCenter::query()->create(['name' => 'Test center', 'owner_user_id' => $owner->id, 'is_active' => true]);
    }
}
