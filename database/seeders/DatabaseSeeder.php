<?php

namespace Database\Seeders;

use App\Enums\RoleType;
use App\Models\Client;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(RegionSeeder::class);

            $client = Client::query()->firstOrCreate(['slug' => 'default'], ['name' => 'LidPro mijozi']);

            $this->seedUser([
                'login' => 'super-admin',
                'name' => 'Super-admin',
                'email' => 'super-admin@lidpro.test',
                'role_slug' => RoleType::SuperAdmin,
                'client_id' => null,
            ], 'lidpro.seeder.super_admin_password', 'LIDPRO_SUPER_ADMIN_PASSWORD');

            $owner = $this->seedUser([
                'login' => 'admin',
                'name' => 'Admin',
                'email' => 'admin@lidpro.test',
                'role_slug' => RoleType::Admin,
                'client_id' => $client->id,
            ], 'lidpro.seeder.admin_password', 'LIDPRO_ADMIN_PASSWORD');

            $center = EducationCenter::query()->firstOrCreate(
                ['owner_user_id' => $owner->getKey()],
                ['name' => $client->name],
            );
            app(DefaultPositionSeeder::class)->forCenter($center);
        });
    }

    /** @param array{login: string, name: string, email: string, role_slug: RoleType, client_id: int|null} $account */
    private function seedUser(array $account, string $configKey, string $passwordVariable): User
    {
        $user = User::query()->firstOrCreate(['login' => $account['login']], function () use ($account, $configKey, $passwordVariable): array {
            $password = config($configKey);

            if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72) {
                throw new RuntimeException("Set {$passwordVariable} to a password between 16 and 72 bytes before seeding.");
            }

            return [...$account, 'password' => $password];
        });

        if ($user->role_slug !== $account['role_slug'] || $user->client_id !== $account['client_id']) {
            throw new RuntimeException("Username {$account['login']} is already assigned to a different account.");
        }

        return $user;
    }
}
