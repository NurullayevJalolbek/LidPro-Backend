<?php

use App\Enums\RoleType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->string('slug', 32)->primary();
            $table->string('name');
        });

        DB::table('roles')->insert([
            ['slug' => RoleType::SuperAdmin->value, 'name' => RoleType::SuperAdmin->label()],
            ['slug' => 'boss', 'name' => 'Boss'],
        ]);

        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 64)->nullable();
        });

        DB::table('users')->select('id')->chunkById(500, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'username' => 'user-'.$user->id,
                ]);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 64)->nullable(false)->change();
            $table->unique('username');
            $table->string('role_slug', 32)->nullable();
            $table->foreign('role_slug')->references('slug')->on('roles')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
        });

        $superAdmin = RoleType::SuperAdmin->value;

        DB::statement("CREATE UNIQUE INDEX users_one_super_admin ON users (role_slug) WHERE role_slug = '{$superAdmin}'");
        DB::statement("CREATE UNIQUE INDEX users_one_boss_per_client ON users (client_id) WHERE role_slug = 'boss' AND client_id IS NOT NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX users_one_boss_per_client');
        DB::statement('DROP INDEX users_one_super_admin');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('client_id');
            $table->dropForeign(['role_slug']);
            $table->dropUnique(['username']);
            $table->dropColumn(['role_slug', 'username']);
        });

        Schema::dropIfExists('clients');
        Schema::dropIfExists('roles');
    }
};
