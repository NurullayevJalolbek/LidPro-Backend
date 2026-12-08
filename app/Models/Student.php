<?php

namespace App\Models;

use App\Enums\GuardianRelationship;
use App\Enums\StudentGender;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['center_id', 'branch_id', 'first_name', 'last_name', 'phone', 'second_phone', 'birth_date', 'is_active',
    'middle_name', 'gender', 'nationality', 'status', 'archived_at', 'admission_year', 'course_started_on', 'student_group_id',
    'region_id', 'locality_id', 'address', 'guardian_name', 'guardian_relationship', 'guardian_phone', 'note',
    ...Student::DOCUMENTS])]
class Student extends Model
{
    public const DOCUMENTS = ['certificate_series', 'certificate_number', 'passport_number', 'pinfl', 'passport_issued_at',
        'guardian_passport_number', 'guardian_pinfl', 'guardian_passport_issued_at', 'guardian_passport_issuer'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date', 'course_started_on' => 'date', 'is_active' => 'boolean', 'archived_at' => 'datetime',
            'status' => StudentStatus::class, 'gender' => StudentGender::class, 'guardian_relationship' => GuardianRelationship::class,
            ...array_fill_keys(self::DOCUMENTS, 'encrypted'),
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudentGroup::class, 'student_group_id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
