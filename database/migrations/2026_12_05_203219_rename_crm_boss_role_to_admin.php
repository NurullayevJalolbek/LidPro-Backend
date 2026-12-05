<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameRole('boss', 'admin', 'Boss', 'Admin');

        DB::statement('DROP INDEX users_one_boss_per_client');
        DB::statement("CREATE UNIQUE INDEX users_one_admin_per_client ON users (client_id) WHERE role_slug = 'admin' AND client_id IS NOT NULL");
    }

    public function down(): void
    {
        $this->renameRole('admin', 'boss', 'Admin', 'Boss');

        DB::statement('DROP INDEX users_one_admin_per_client');
        DB::statement("CREATE UNIQUE INDEX users_one_boss_per_client ON users (client_id) WHERE role_slug = 'boss' AND client_id IS NOT NULL");
    }

    private function renameRole(string $from, string $to, string $previousName, string $name): void
    {
        DB::table('roles')->insert(['slug' => $to, 'name' => $name]);

        $usersWithRole = DB::table('users')->where('role_slug', $from);

        DB::table('personal_access_tokens')
            ->where('tokenable_type', 'App\Models\User')
            ->whereIn('tokenable_id', (clone $usersWithRole)->select('id'))
            ->select('id', 'abilities')
            ->chunkById(500, function (Collection $tokens) use ($from, $to): void {
                foreach ($tokens as $token) {
                    $abilities = json_decode($token->abilities ?? '[]', true, flags: JSON_THROW_ON_ERROR);

                    if (! is_array($abilities) || ! in_array($from, $abilities, true)) {
                        continue;
                    }

                    $abilities = array_map(fn (string $ability): string => $ability === $from ? $to : $ability, $abilities);
                    DB::table('personal_access_tokens')->where('id', $token->id)->update([
                        'abilities' => json_encode($abilities, JSON_THROW_ON_ERROR),
                    ]);
                }
            });

        $seedAccount = (clone $usersWithRole)->where('username', $from);
        (clone $seedAccount)->where('name', $previousName)->update(['name' => $name]);
        $seedAccount->update(['username' => $to]);

        $usersWithRole->update(['role_slug' => $to]);

        DB::table('roles')->where('slug', $from)->delete();
    }
};
