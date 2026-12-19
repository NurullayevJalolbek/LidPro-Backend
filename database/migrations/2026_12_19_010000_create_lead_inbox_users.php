<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_inbox_users', function (Blueprint $table): void {
            $table->foreignId('pipeline_id')->constrained('lead_pipelines')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['pipeline_id', 'user_id']);
            $table->index(['user_id', 'pipeline_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_inbox_users');
    }
};
