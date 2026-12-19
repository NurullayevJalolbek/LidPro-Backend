<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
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
        return [
            'name' => ['required', 'string', 'max:80'],
            'stage_labels' => ['nullable', 'array', 'max:50'],
            'layout' => ['sometimes', 'required', 'array:order,colors,accept'],
            'layout.order' => ['required_with:layout', 'array', 'list', 'max:50'],
            'layout.order.*' => ['required', 'string', 'distinct', 'max:20'],
            'layout.colors' => ['sometimes', 'array', 'max:50'],
            'layout.colors.*' => ['string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'layout.accept' => ['required_with:layout', 'string', 'max:20'],
            'stage_labels.*' => ['nullable', 'string', 'max:60'],
        ];
    }
}
