<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->nullable()->unique()->constrained('education_centers')->cascadeOnDelete();
            $table->string('slug', 80)->unique();
            $table->string('organization');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->json('texts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_policies');
    }
};
