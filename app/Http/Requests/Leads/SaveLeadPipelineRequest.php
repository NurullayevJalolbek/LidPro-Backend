<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use App\Enums\LeadStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveLeadPipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeadSettings]);
    }

    public function rules(): array
    {
        $stages = implode(',', array_column(LeadStage::cases(), 'value'));

        return [
            'name' => ['required', 'string', 'max:80'],
            'stage_labels' => ['nullable', "array:$stages"],
            'stage_labels.*' => ['nullable', 'string', 'max:60'],
        ];
    }
}
