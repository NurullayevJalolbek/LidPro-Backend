<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
        });

        Schema::table('branches', function (Blueprint $table): void {
            $table->foreignId('company_id')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->index(['center_id', 'company_id']);
            $table->foreign(['center_id', 'company_id'])->references(['center_id', 'id'])->on('companies')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropForeign(['center_id', 'company_id']);
            $table->dropIndex(['center_id', 'company_id']);
            $table->dropColumn(['company_id', 'latitude', 'longitude']);
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
