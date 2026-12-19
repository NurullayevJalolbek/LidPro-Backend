<?php

use App\Enums\CenterPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [CenterPermission::ViewSchedule, CenterPermission::ManageSchedule];

    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id');
            $table->foreignId('branch_id');
            $table->string('name', 80);
            $table->unsignedSmallInteger('capacity');
            $table->string('equipment', 150)->nullable();
            $table->timestamps();
            $table->unique(['center_id', 'branch_id', 'id']);
            $table->unique(['center_id', 'branch_id', 'name']);
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->cascadeOnDelete();
        });
        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id');
            $table->foreignId('branch_id');
            $table->foreignId('room_id');
            $table->foreignId('group_id');
            $table->foreignId('teacher_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('subject', 80);
            $table->date('day');
            $table->unsignedSmallInteger('start');
            $table->unsignedSmallInteger('end');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['center_id', 'day', 'branch_id']);
            $table->foreign(['center_id', 'branch_id', 'room_id'])->references(['center_id', 'branch_id', 'id'])->on('classrooms');
            $table->foreign(['center_id', 'branch_id', 'group_id'])->references(['center_id', 'branch_id', 'id'])->on('student_groups');
        });
        foreach (self::PERMISSIONS as $permission) {
            DB::table('permissions')->insertOrIgnore(['name' => $permission->value, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('classrooms');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_column(self::PERMISSIONS, 'value'))->delete();
    }
};
