<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use App\Enums\LeadStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoveLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeads]);
    }

    public function rules(): array
    {
        return ['stage' => ['required', Rule::enum(LeadStage::class)]];
    }
}
