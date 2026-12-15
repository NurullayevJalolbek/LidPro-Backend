<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\RoleType;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seed_creates_two_accounts_that_keep_their_passwords_on_rerun(): void
    {
        config([
            'lidpro.seeder.super_admin_password' => 'test-super-admin-password',
            'lidpro.seeder.admin_password' => 'test-admin-password',
        ]);

        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('platform_roles', 2);
        $this->assertDatabaseHas('platform_roles', ['slug' => 'admin', 'name' => 'Admin']);
        $this->assertDatabaseMissing('platform_roles', ['slug' => 'boss']);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('clients', 1);

        $superAdmin = User::query()->where('login', 'super-admin')->sole();
        $crmAdmin = User::query()->where('login', 'admin')->sole();

        $this->assertSame(RoleType::SuperAdmin, $superAdmin->role_slug);
        $this->assertNull($superAdmin->client_id);
        $this->assertSame(RoleType::Admin, $crmAdmin->role_slug);
        $this->assertNotNull($crmAdmin->client_id);
        $this->assertTrue(Hash::check('test-super-admin-password', $superAdmin->password));
        $this->assertTrue(Hash::check('test-admin-password', $crmAdmin->password));

        config(['lidpro.seeder.admin_password' => 'another-test-password']);
        $this->seed();
        $this->assertSame($crmAdmin->password, $crmAdmin->refresh()->password);
    }

    public function test_second_super_admin_is_rejected(): void
    {
        User::factory()->create(['role_slug' => RoleType::SuperAdmin]);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['role_slug' => RoleType::SuperAdmin]);
    }

    public function test_each_client_can_have_one_admin(): void
    {
        $first = Client::query()->create(['slug' => 'first', 'name' => 'First']);
        $second = Client::query()->create(['slug' => 'second', 'name' => 'Second']);

        User::factory()->for($first)->create(['role_slug' => RoleType::Admin]);
        User::factory()->for($second)->create(['role_slug' => RoleType::Admin]);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->for($first)->create(['role_slug' => RoleType::Admin]);
    }

    public function test_seeded_admin_login_returns_the_role_and_client_id(): void
    {
        config([
            'lidpro.seeder.super_admin_password' => 'test-super-admin-password',
            'lidpro.seeder.admin_password' => 'test-admin-password',
        ]);
        $this->seed();

        $client = Client::query()->sole();

        $response = $this->postJson(route('api.v1.auth.login'), [
            'username' => 'admin',
            'password' => 'test-admin-password',
        ])->assertOk()
            ->assertJsonPath('data.user.username', 'admin')
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonPath('data.user.client_id', $client->id);

        $token = PersonalAccessToken::findToken($response->json('data.token'));
        $this->assertSame([RoleType::Admin->value], $token->abilities);
    }

    public function test_role_migration_keeps_the_existing_account_password_client_and_token(): void
    {
        config([
            'lidpro.seeder.super_admin_password' => 'test-super-admin-password',
            'lidpro.seeder.admin_password' => 'test-admin-password',
        ]);
        $this->seed();

        $crmAdmin = User::query()->where('login', 'admin')->sole();
        $token = $crmAdmin->createToken('existing', [RoleType::Admin->value]);
        $migration = require database_path('migrations/2026_12_05_203219_rename_crm_boss_role_to_admin.php');

        $teams = require database_path('migrations/2026_12_05_211114_create_permission_tables.php');
        $centers = require database_path('migrations/2026_12_05_211113_create_crm_tenant_tables.php');
        $profiles = require database_path('migrations/2026_12_05_221537_add_company_and_staff_profiles.php');
        $leads = require database_path('migrations/2026_12_08_000000_create_leads_module.php');
        $leads->down();
        $students = require database_path('migrations/2026_12_06_230000_expand_students.php');
        $students->down();
        $profiles->down();
        $teams->down();
        $centers->down();
        $migration->down();

        $this->assertDatabaseHas('users', ['id' => $crmAdmin->id, 'username' => 'boss', 'role_slug' => 'boss']);
        $this->assertSame(['boss'], $token->accessToken->refresh()->abilities);

        $migration->up();
        $centers->up();
        $teams->up();
        $profiles->up();
        $students->up();
        $leads->up();

        $this->assertDatabaseHas('users', [
            'id' => $crmAdmin->id,
            'login' => 'admin',
            'role_slug' => 'admin',
            'client_id' => $crmAdmin->client_id,
            'password' => $crmAdmin->password,
        ]);
        $this->assertSame([RoleType::Admin->value], $token->accessToken->refresh()->abilities);
    }
}
