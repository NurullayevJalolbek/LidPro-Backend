<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->string('name');
            $table->string('director_name')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('second_phone', 32)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('tax_id', 9)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_code', 5)->nullable();
            $table->string('activity_code', 5)->nullable();
            $table->text('account_number')->nullable();
            $table->text('passport_series')->nullable();
            $table->text('passport_number')->nullable();
            $table->text('passport_issued_at')->nullable();
            $table->text('passport_issuer')->nullable();
            $table->text('director_address')->nullable();
            $table->text('director_birth_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['center_id', 'id']);
            $table->unique(['center_id', 'tax_id']);
        });

        Schema::table('staff', function (Blueprint $table): void {
            $table->text('avatar')->nullable();
            $table->unique(['center_id', 'user_id']);
            $table->unique(['center_id', 'id']);
        });

        Schema::create('company_staff', function (Blueprint $table): void {
            $table->foreignId('center_id');
            $table->foreignId('company_id');
            $table->foreignId('staff_id');
            $table->primary(['company_id', 'staff_id']);
            $table->foreign(['center_id', 'company_id'])->references(['center_id', 'id'])->on('companies')->cascadeOnDelete();
            $table->foreign(['center_id', 'staff_id'])->references(['center_id', 'id'])->on('staff')->cascadeOnDelete();
            $table->index(['center_id', 'staff_id']);
        });

        Schema::table('center_users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
            $table->boolean('manages_credentials')->default(false);
        });

        DB::table('permissions')->insertOrIgnore([
            ['name' => 'companies.view', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'companies.view')->where('guard_name', 'web')->delete();
        Schema::dropIfExists('company_staff');
        Schema::dropIfExists('companies');

        Schema::table('center_users', function (Blueprint $table): void {
            $table->dropColumn(['is_active', 'manages_credentials']);
        });
        Schema::table('staff', function (Blueprint $table): void {
            $table->dropUnique(['center_id', 'user_id']);
            $table->dropUnique(['center_id', 'id']);
            $table->dropColumn('avatar');
        });
    }
};
