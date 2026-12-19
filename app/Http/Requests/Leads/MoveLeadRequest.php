<?php

namespace App\Http\Requests\Leads;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MoveLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::ManageLeads]);
    }

    public function rules(): array
    {
        return ['stage' => ['required', 'string', 'max:20']];
    }
}
