<?php

namespace App\Http\Requests\Crm;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

abstract class ManageAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('access', [$this->route('center'), CenterPermission::ManageAccess]);

        return true;
    }

    protected function permissions(): array
    {
        return [
            'permissions' => ['present', 'array', 'max:10'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_map(
                fn (CenterPermission $permission): string => $permission->value,
                array_filter(CenterPermission::cases(), fn (CenterPermission $permission): bool => $permission->isDelegable()),
            ))],
        ];
    }
}
