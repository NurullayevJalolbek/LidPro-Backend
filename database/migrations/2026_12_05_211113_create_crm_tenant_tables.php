<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('roles', 'platform_roles');

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('username', 'login');
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('education_centers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('owner_user_id');
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->string('name');
            $table->string('address');
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['center_id', 'id']);
        });

        Schema::create('center_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['center_id', 'user_id']);
            $table->index(['user_id', 'center_id']);
        });

        Schema::create('branch_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id');
            $table->foreignId('branch_id');
            $table->foreignId('user_id');
            $table->timestamps();
            $table->unique(['center_id', 'branch_id', 'user_id']);
            $table->index(['center_id', 'user_id']);
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->cascadeOnDelete();
            $table->foreign(['center_id', 'user_id'])->references(['center_id', 'user_id'])->on('center_users')->cascadeOnDelete();
        });

        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 32);
            $table->string('position');
            $table->date('hired_at');
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('branch_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone', 32);
            $table->string('second_phone', 32)->nullable();
            $table->date('birth_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->restrictOnDelete();
            $table->index(['center_id', 'branch_id']);
        });

        $owners = DB::table('clients')
            ->join('users', 'users.client_id', '=', 'clients.id')
            ->where('users.role_slug', 'admin')
            ->selectRaw('users.id, clients.name, users.phone, 1 = 1, clients.created_at, clients.updated_at');

        DB::table('education_centers')->insertUsing(['owner_user_id', 'name', 'phone', 'is_active', 'created_at', 'updated_at'], $owners);
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('branch_users');
        Schema::dropIfExists('center_users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('education_centers');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'is_active']);
            $table->renameColumn('login', 'username');
        });
        Schema::rename('platform_roles', 'roles');
    }
};
