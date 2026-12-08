<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 32);
            $table->timestamps();
            $table->unique(['center_id', 'name']);
            $table->unique(['center_id', 'id']);
        });

        Schema::table('staff', function (Blueprint $table): void {
            $table->foreignId('position_id')->nullable()->index();
            $table->foreign(['center_id', 'position_id'])->references(['center_id', 'id'])->on('positions')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->dropForeign(['center_id', 'position_id']);
            $table->dropIndex(['position_id']);
            $table->dropColumn('position_id');
        });

        Schema::dropIfExists('positions');
    }
};
