<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regions', function (Blueprint $table): void {
            $table->foreignId('region_id')->nullable()->constrained('regions')->restrictOnDelete();
            $table->index(['region_id', 'type']);
        });

        DB::table('regions')->whereNotNull('parent_code')->update([
            'region_id' => DB::raw('(select parent.id from regions as parent where parent.code = regions.parent_code)'),
        ]);

        Schema::table('regions', function (Blueprint $table): void {
            $table->dropForeign(['parent_code']);
            $table->dropIndex(['parent_code', 'type']);
            $table->dropColumn('parent_code');
        });
    }

    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table): void {
            $table->string('parent_code', 10)->nullable();
            $table->foreign('parent_code')->references('code')->on('regions')->restrictOnDelete();
            $table->index(['parent_code', 'type']);
        });

        DB::table('regions')->whereNotNull('region_id')->update([
            'parent_code' => DB::raw('(select parent.code from regions as parent where parent.id = regions.region_id)'),
        ]);

        Schema::table('regions', function (Blueprint $table): void {
            $table->dropForeign(['region_id']);
            $table->dropIndex(['region_id', 'type']);
            $table->dropColumn('region_id');
        });
    }
};
