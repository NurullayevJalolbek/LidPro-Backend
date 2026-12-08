<?php

namespace App\Http\Requests\Students;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StudentAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::AssignStudents]);
    }

    public function rules(): array
    {
        if ($this->routeIs('*.students.groups.store')) {
            return [
                'name' => ['required', 'string', 'max:120'],
                'branch_id' => StudentFields::branch($this->route('center'), $this->user()),
            ];
        }

        return ['group_id' => ['present', 'nullable', 'integer', 'min:1']];
    }
}
