<?php

namespace Tests\Feature\Crm;

use App\Enums\CenterPermission;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\ScheduleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_board_scopes_resources_and_checks_overlaps_capacity_and_version(): void
    {
        $owner = User::factory()->create(['login' => 'admin']);
        $center = $owner->ownedCenters()->create(['name' => 'Demo']);
        $path = "/api/v1/centers/$center->id/schedule";
        $this->getJson($path)->assertUnauthorized();
        $this->seed(ScheduleSeeder::class);
        $count = Lesson::count();
        $this->seed(ScheduleSeeder::class);
        $this->assertSame($count, Lesson::count());
        $this->withToken($owner->createToken('demo')->plainTextToken);
        $data = $this->getJson($path)->assertOk()->assertJsonCount(6, 'data.rooms')->assertJsonCount(6, 'data.teachers')
            ->assertJsonCount(2, 'data.branches')->assertJsonStructure(['data' => ['groups', 'lessons', 'monday']])->json('data');
        $branch = $data['branch_id'];
        $this->getJson("$path?branch_id=99999")->assertNotFound();
        $this->getJson("$path?day=bad")->assertUnprocessable();
        $this->postJson("$path/resources", [])->assertUnprocessable();
        $this->postJson("$path/lessons", [])->assertUnprocessable();
        $room = ['kind' => 'room', 'name' => 'Test', 'branch_id' => $branch, 'capacity' => 2];
        $roomId = $this->postJson("$path/resources", $room)->assertOk()->json('data.id');
        $this->postJson("$path/resources", $room)->assertUnprocessable();
        $group = $this->postJson("$path/resources", ['branch_id' => $branch, 'kind' => 'group', 'name' => 'New'])->assertOk()->json('data.id');
        $input = ['branch_id' => $branch, 'group_id' => $data['groups'][0]['id'], 'teacher_id' => $data['teachers'][0]['id'],
            'room_id' => $roomId, 'subject' => 'Test', 'day' => '2034-01-02', 'start' => 600, 'end' => 690];
        $this->postJson("$path/lessons", $input)->assertUnprocessable()->assertJsonValidationErrors('room_id');
        $this->postJson("$path/resources", [...$room, 'id' => $roomId, 'capacity' => 18])->assertOk();
        $this->postJson("$path/lessons", [...$input, 'room_id' => 99999])->assertNotFound();
        $id = $this->postJson("$path/lessons", [...$input, 'weeks' => 2, 'weekdays' => [1, 3]])->assertOk()->assertJsonCount(4, 'data.ids')->json('data.ids.0');
        $second = $data['branches'][1]['id'];
        $next = $this->getJson("$path?branch_id=$second")->assertOk()->json('data');
        $otherBranch = [...$input, 'branch_id' => $second, 'group_id' => $next['groups'][0]['id'], 'room_id' => $next['rooms'][0]['id']];
        $this->postJson("$path/lessons", $otherBranch)->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
        $this->postJson("$path/lessons", [...$otherBranch, 'room_id' => $roomId])->assertNotFound();
        $this->postJson("$path/lessons", [...$input, 'id' => $id, 'version' => 1, 'weeks' => 3])->assertUnprocessable();
        $this->postJson("$path/resources", [...$room, 'id' => $roomId])->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $other = [...$input, 'teacher_id' => $data['teachers'][1]['id'], 'room_id' => $data['rooms'][1]['id'], 'group_id' => $group];
        foreach (['teacher_id', 'group_id', 'room_id'] as $key) {
            $this->postJson("$path/lessons", [...$other, $key => $input[$key]])->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->postJson("$path/lessons", [...$input, 'day' => '2033-12-26', 'weeks' => 2])->assertUnprocessable();
        $this->assertSame($count + 4, Lesson::count());
        $this->postJson("$path/lessons", [...$input, 'start' => 690, 'end' => 750])->assertOk();
        $this->postJson("$path/lessons", [...$input, 'id' => $id, 'version' => 1, 'end' => 645])->assertOk();
        $this->deleteJson("$path/lessons/$id", ['version' => 1])->assertConflict();
        $this->deleteJson("$path/lessons/$id", ['version' => 2])->assertOk();
        $this->deleteJson("$path/lessons/$id", ['version' => 2])->assertNotFound();
        $member = $center->members()->first();
        Auth::forgetGuards();
        $this->withToken($member->createToken('member')->plainTextToken);
        $this->getJson($path)->assertForbidden();
        setPermissionsTeamId($center->id);
        $member->givePermissionTo(CenterPermission::ViewSchedule);
        setPermissionsTeamId(null);
        $member->branchAssignments()->where('branch_id', $branch)->delete();
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data.branches');
        $this->getJson("$path?branch_id=$branch")->assertNotFound();
        $this->postJson("$path/resources", $room)->assertForbidden();
        $this->postJson("$path/lessons", $input)->assertForbidden();
        $this->deleteJson("$path/lessons/$id", ['version' => 1])->assertForbidden();
    }
}
