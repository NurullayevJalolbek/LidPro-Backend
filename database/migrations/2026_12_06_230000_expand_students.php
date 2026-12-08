<?php

use App\Enums\CenterPermission;
use App\Enums\StudentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('center_id')->constrained('education_centers')->cascadeOnDelete();
            $table->foreignId('branch_id');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['center_id', 'branch_id', 'id']);
            $table->unique(['center_id', 'branch_id', 'name']);
            $table->foreign(['center_id', 'branch_id'])->references(['center_id', 'id'])->on('branches')->restrictOnDelete();
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->change();
            $table->string('middle_name', 120)->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('nationality', 80)->nullable();
            $table->string('status', 16)->default(StudentStatus::Active->value);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedSmallInteger('admission_year')->nullable();
            $table->foreignId('student_group_id')->nullable();
            $table->foreign(['center_id', 'branch_id', 'student_group_id'])->references(['center_id', 'branch_id', 'id'])->on('student_groups');
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->foreignId('locality_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relationship', 16)->nullable();
            $table->string('guardian_phone', 32)->nullable();
            $table->text('note')->nullable();
            foreach (['certificate_series', 'certificate_number', 'passport_number', 'pinfl', 'passport_issued_at',
                'guardian_passport_number', 'guardian_pinfl', 'guardian_passport_issued_at', 'guardian_passport_issuer'] as $field) {
                $table->text($field)->nullable();
            }
            $table->index(['center_id', 'archived_at', 'id']);
            $table->index(['student_group_id']);
        });

        DB::table('students')->where('is_active', false)->update(['status' => StudentStatus::Paused->value]);
        foreach (array_filter(CenterPermission::cases(), fn (CenterPermission $value) => str_starts_with($value->value, 'students.')) as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $permission->value, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('students')->whereNull('phone')->update(['phone' => '']);
        Schema::table('students', function (Blueprint $table): void {
            $table->dropForeign(['center_id', 'branch_id', 'student_group_id']);
            $table->dropForeign(['region_id']);
            $table->dropForeign(['locality_id']);
            $table->dropIndex(['center_id', 'archived_at', 'id']);
            $table->dropIndex(['student_group_id']);
            $table->dropColumn(['middle_name', 'gender', 'nationality', 'status', 'archived_at', 'admission_year',
                'student_group_id', 'region_id', 'locality_id', 'address', 'guardian_name', 'guardian_relationship',
                'guardian_phone', 'note', 'certificate_series', 'certificate_number', 'passport_number', 'pinfl',
                'passport_issued_at', 'guardian_passport_number', 'guardian_pinfl', 'guardian_passport_issued_at', 'guardian_passport_issuer']);
            $table->string('phone', 32)->nullable(false)->change();
        });
        Schema::dropIfExists('student_groups');
        DB::table('permissions')->where('name', 'like', 'students.%')->where('guard_name', 'web')->delete();
    }
};
