<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use App\Enums\LeadStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeads]);
    }

    public function rules(): array
    {
        return [
            'pipeline_id' => ['required', 'integer', Rule::exists('lead_pipelines', 'id')->where('center_id', $this->route('center')->id)],
            'branch_id' => ['required', 'integer', 'min:1'], 'assignee_id' => ['nullable', 'integer', 'min:1'],
            'name' => ['required_without_all:phone,email', 'nullable', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:45'], 'email' => ['nullable', 'email:rfc', 'max:255'],
            'note' => ['nullable', 'string', 'max:4000'], 'stage' => ['required', Rule::enum(LeadStage::class)],
        ];
    }
}
