<?php

namespace App\Http\Requests\Students;

use App\Enums\GuardianRelationship;
use App\Enums\StudentGender;
use App\Enums\StudentStatus;
use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\Region;
use App\Models\Student;
use App\Models\User;
use App\Scopes\BranchScope;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StudentFields
{
    public static function rules(EducationCenter $center, User $user, bool $documents): array
    {
        $requiredName = ['required', 'string', 'max:120'];
        $date = ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'];

        return [
            'branch_id' => self::branch($center, $user),
            'first_name' => $requiredName,
            'last_name' => $requiredName,
            'middle_name' => ['nullable', 'string', 'max:120'],
            'birth_date' => $date,
            'gender' => ['nullable', Rule::enum(StudentGender::class)],
            'nationality' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:32'],
            'second_phone' => ['nullable', 'string', 'max:32'],
            'status' => ['sometimes', 'required', Rule::enum(StudentStatus::class)],
            'admission_year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 1)],
            'course_started_on' => ['nullable', 'date_format:Y-m-d'],
            'region_id' => ['nullable', 'integer', Rule::exists('regions', 'id')->whereNull('region_id')],
            'locality_id' => ['nullable', 'integer', Rule::exists('regions', 'id')->whereNotNull('region_id')],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', Rule::enum(GuardianRelationship::class)],
            'guardian_phone' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:2000'],
            ...($documents ? [
                'certificate_series' => ['nullable', 'string', 'max:16'],
                'certificate_number' => ['nullable', 'string', 'max:24'],
                'passport_number' => ['nullable', 'string', 'max:24'],
                'pinfl' => ['nullable', 'string', 'regex:/^\d{14}$/D'],
                'passport_issued_at' => $date,
                'guardian_passport_number' => ['nullable', 'string', 'max:24'],
                'guardian_pinfl' => ['nullable', 'string', 'regex:/^\d{14}$/D'],
                'guardian_passport_issued_at' => $date,
                'guardian_passport_issuer' => ['nullable', 'string', 'max:255'],
            ] : array_fill_keys(Student::DOCUMENTS, ['missing'])),
        ];
    }

    public static function branch(EducationCenter $center, User $user): array
    {
        return ['bail', 'required', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($center, $user): void {
            if (! BranchScope::apply(Branch::query(), $center, $user, 'id')->whereKey($value)->exists()) {
                $fail('Tanlangan filialga kirish huquqingiz yo‘q yoki u topilmadi.');
            }
        }];
    }

    public static function locality(Validator $validator): void
    {
        $data = $validator->getData();
        if ($validator->errors()->hasAny(['region_id', 'locality_id']) || empty($data['locality_id'])) {
            return;
        }

        $locality = Region::query()->with('parent:id,region_id')->find($data['locality_id']);
        if (! isset($data['region_id']) || ! in_array((int) $data['region_id'], [$locality?->region_id, $locality?->parent?->region_id], true)) {
            $validator->errors()->add('locality_id', 'Shahar yoki tuman tanlangan viloyatga tegishli bo‘lishi kerak.');
        }
    }
}
