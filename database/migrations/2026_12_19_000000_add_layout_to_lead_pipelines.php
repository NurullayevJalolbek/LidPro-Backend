<?php

use App\Enums\LeadStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_pipelines', fn (Blueprint $table) => $table->json('layout')->nullable());
    }

    public function down(): void
    {
        if (DB::table('leads')->whereNotIn('stage', array_column(LeadStage::cases(), 'value'))->exists()) {
            throw new RuntimeException('Avval qo‘shimcha voronkalardagi lidlarni asosiy bosqichlarga o‘tkazing.');
        }
        Schema::table('lead_pipelines', fn (Blueprint $table) => $table->dropColumn('layout'));
    }
};
