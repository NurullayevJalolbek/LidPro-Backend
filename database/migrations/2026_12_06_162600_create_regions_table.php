<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10);
            $table->string('parent_code', 10)->nullable();
            $table->string('name');
            $table->string('type', 16);
            $table->timestamps();

            $table->unique('code');
            $table->foreign('parent_code')->references('code')->on('regions')->restrictOnDelete();
            $table->index(['parent_code', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table): void {
            $table->dropForeign(['parent_code']);
        });

        Schema::dropIfExists('regions');
    }
};
