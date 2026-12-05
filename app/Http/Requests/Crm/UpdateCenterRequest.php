<?php

namespace App\Http\Requests\Crm;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('access', [$this->route('center'), CenterPermission::EditCenter]);

        return true;
    }

    public function rules(): array
    {
        $owner = $this->route('center')->isOwnedBy($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => $owner ? ['sometimes', 'boolean'] : ['missing'],
        ];
    }
}
