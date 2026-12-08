<?php

namespace App\Http\Requests\Students;

use App\Enums\CenterPermission;
use App\Enums\StudentGender;
use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), $this->routeIs('*.students.export')
            ? CenterPermission::StudentWorkbook
            : CenterPermission::ViewStudents]);
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'between:1,100000'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::enum(StudentStatus::class)],
            'gender' => ['nullable', Rule::enum(StudentGender::class)],
            'nationality' => ['nullable', 'string', 'max:80'],
            'archived' => ['sometimes', 'boolean'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'group_id' => ['nullable', 'integer', 'min:1'],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'locality_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
