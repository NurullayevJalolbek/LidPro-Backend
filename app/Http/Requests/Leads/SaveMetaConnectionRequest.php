<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveMetaConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeadSettings]);
    }

    public function rules(): array
    {
        $center = $this->route('center')->id;

        return [
            'page_id' => ['required', 'string', 'regex:/^[0-9]{1,40}$/D'],
            'page_token' => ['required', 'string', 'min:10', 'max:4096', 'regex:/^[a-zA-Z0-9._|-]+$/D'],
            'form_id' => ['nullable', 'string', 'regex:/^[0-9]{1,40}$/D'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('center_id', $center)->where('is_active', true)],
            'pipeline_id' => ['required', 'integer', Rule::exists('lead_pipelines', 'id')->where('center_id', $center)],
        ];
    }
}
