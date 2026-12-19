<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use App\Enums\LeadSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeadListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ViewLeads]);
    }

    public function rules(): array
    {
        return [
            'pipeline_id' => ['required', 'integer', 'min:1'], 'branch_id' => ['nullable', 'integer', 'min:1'],
            'assignee_id' => ['nullable', 'integer', 'min:1'], 'source' => ['nullable', Rule::enum(LeadSource::class)],
            'stage' => ['nullable', 'string', 'max:20'], 'search' => ['nullable', 'string', 'max:180'],
            'archived' => ['nullable', 'boolean'], 'view' => ['nullable', Rule::in(['board', 'list'])],
            'only_stages' => ['sometimes', 'array', 'list', 'min:1', 'max:2'],
            'only_stages.*' => ['required', 'string', 'max:20', 'distinct'],
            'column_pages' => ['sometimes', 'array', 'max:50'],
            'column_pages.*' => ['integer', 'between:1,1000000'],
            'page' => ['nullable', 'integer', 'between:1,10000'], 'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
