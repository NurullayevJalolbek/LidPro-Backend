<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AssignLeadsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeads]);
    }

    public function rules(): array
    {
        return [
            'pipeline_id' => ['required', 'integer', 'min:1'],
            'ids' => ['required', 'array', 'list', 'max:100'],
            'ids.*' => ['integer', 'min:1', 'distinct'],
            'assignee_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
