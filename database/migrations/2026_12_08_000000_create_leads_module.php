<?php

use App\Enums\CenterPermission;
use App\Enums\LeadStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_pipelines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->string('name', 80);
            $table->json('stage_labels')->nullable();
            $table->timestamps();
            $table->unique(['center_id', 'id']);
            $table->unique(['center_id', 'name']);
        });

        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('pipeline_id');
            $table->foreignId('branch_id');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 180)->nullable();
            $table->string('phone', 45)->nullable();
            $table->string('email')->nullable();
            $table->text('note')->nullable();
            $table->string('stage', 20)->default(LeadStage::Inbox->value);
            $table->string('source', 20);
            $table->string('meta_lead_id', 40)->nullable()->unique();
            $table->string('meta_form_id', 40)->nullable();
            $table->string('meta_ad_id', 40)->nullable();
            $table->text('answers')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->foreign(['center_id', 'pipeline_id'])->references(['center_id', 'id'])->on('lead_pipelines')->cascadeOnDelete();
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->restrictOnDelete();
            $table->index(['center_id', 'pipeline_id', 'archived_at', 'stage', 'id']);
        });

        Schema::create('meta_lead_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('pipeline_id');
            $table->foreignId('branch_id');
            $table->string('page_id', 40)->unique();
            $table->string('page_name', 180);
            $table->text('page_token')->nullable();
            $table->string('form_id', 40)->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamp('last_received_at')->nullable();
            $table->timestamps();
            $table->foreign(['center_id', 'pipeline_id'])->references(['center_id', 'id'])->on('lead_pipelines')->cascadeOnDelete();
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->restrictOnDelete();
        });

        Schema::create('meta_lead_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('connection_id')->constrained('meta_lead_connections')->cascadeOnDelete();
            $table->string('lead_id', 40)->unique();
            $table->string('form_id', 40)->nullable();
            $table->string('platform', 20)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at');
            $table->timestamp('processed_at')->nullable();
            $table->string('last_error', 190)->nullable();
            $table->timestamps();
            $table->index(['processed_at', 'available_at']);
        });

        foreach ([CenterPermission::ViewLeads, CenterPermission::ManageLeads, CenterPermission::ManageLeadSettings] as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $permission->value, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_lead_deliveries');
        Schema::dropIfExists('meta_lead_connections');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('lead_pipelines');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', [
            CenterPermission::ViewLeads->value, CenterPermission::ManageLeads->value, CenterPermission::ManageLeadSettings->value,
        ])->delete();
    }
};
