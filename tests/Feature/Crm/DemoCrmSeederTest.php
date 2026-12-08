<?php

namespace Tests\Feature\Crm;

use App\Enums\DefaultPosition;
use App\Models\User;
use App\Services\Crm\CenterTeam;
use Database\Seeders\DemoCrmSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DemoCrmSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_seeder_creates_assignments_once_and_keeps_teacher_subjects_separate(): void
    {
        $owner = User::factory()->create(['login' => 'admin']);
        $center = $owner->ownedCenters()->create(['name' => 'Demo test center']);

        $this->seed(DemoCrmSeeder::class);
        $this->seed(DemoCrmSeeder::class);

        $company = $center->companies()->sole();
        $this->assertSame('Toshkent shahri', $company->province->name);
        $this->assertSame('Mirobod tumani', $company->locality->name);
        $this->assertSame('00000000000000000842', $company->account_number);
        $this->assertStringStartsWith('data:image/png;base64,', $company->logo);
        $this->assertSame(3, $center->branches()->whereNotNull('phone')->whereNotNull('latitude')->whereNotNull('longitude')->count());
        $this->assertSame(3, $center->branches()->where('company_id', $company->id)->count());
        $this->assertSame(10, $center->members()->count());
        $this->assertDatabaseCount('company_staff', 10);
        $this->assertDatabaseCount('branch_users', 10);
        $this->assertSame(count(DefaultPosition::cases()), $center->positions()->count());

        $token = $owner->createToken('demo-fixtures-test')->plainTextToken;
        $response = $this->withToken($token)->getJson("/api/v1/centers/{$center->id}/access")
            ->assertOk()->assertJsonCount(10, 'data.members');
        foreach ($response->json('data.members') as $member) {
            $this->assertNotEmpty($member['note']);
            $this->assertNotEmpty($member['hired_at']);
            $this->assertStringStartsWith('+99800', $member['phone']);
            $this->assertStringStartsWith('data:image/png;base64,', $member['avatar']);
        }

        app(CenterTeam::class)->run($center, $owner, function () use ($center): void {
            $teacher = Role::query()->where('center_id', $center->id)->where('name', 'O‘qituvchi')->sole();
            $teachers = $center->members()->role($teacher)->with('staffProfiles')->get();

            $this->assertCount(4, $teachers);
            $this->assertCount(4, $teachers->map(fn (User $user) => $user->staffProfiles->sole()->position_id)->unique());
        });
    }

    public function test_reseeding_enriches_legacy_demo_rows_without_overwriting_custom_edits_or_creating_duplicates(): void
    {
        $owner = User::factory()->create(['login' => 'admin']);
        $center = $owner->ownedCenters()->create(['name' => 'Demo test center']);
        $unrelated = $center->companies()->create(['name' => 'Other academy']);
        $this->seed(DemoCrmSeeder::class);

        $company = $center->companies()->where('name', 'LidPro Demo Akademiyasi')->sole();
        $company->update(['address' => 'Toshkent, demo asosiy ofis', 'latitude' => 41.311081, 'longitude' => 69.240562, 'bank_name' => 'Edited bank']);
        $branch = $center->branches()->where('name', 'Yunusobod filiali')->sole();
        $branch->update(['name' => 'Yunusobod demo filiali', 'address' => 'Yunusobod tumani', 'phone' => null]);
        $teacher = User::query()->where('login', "lidpro-demo-{$center->id}-russian")->sole();
        $teacher->update(['name' => 'Demo Rus tili ustoz', 'phone' => null]);
        $staff = $teacher->staffProfiles()->sole();
        $staff->update([
            'name' => 'Demo Rus tili ustoz', 'phone' => '', 'avatar' => null, 'note' => null,
            'hired_at' => $staff->created_at->toDateString(),
        ]);
        $password = $teacher->password;
        $staffId = $staff->id;

        $this->seed(DemoCrmSeeder::class);

        $this->assertSame('Edited bank', $company->refresh()->bank_name);
        $this->assertSame('Mirobod tumani, Ma’rifat ko‘chasi, 24-uy', $company->address);
        $this->assertSame(41.294030, $company->latitude);
        $this->assertSame('Yunusobod filiali', $branch->refresh()->name);
        $this->assertSame('+998008421101', $branch->phone);
        $this->assertSame($password, $teacher->refresh()->password);
        $this->assertSame('Malika Qodirova Bahodir qizi', $teacher->name);
        $this->assertSame($staffId, $staff->refresh()->id);
        $this->assertSame('2023-09-04', $staff->hired_at->toDateString());
        $this->assertSame(10, $center->members()->count());
        $this->assertSame(3, $center->branches()->count());
        $this->assertNull($unrelated->refresh()->logo);
    }
}
