<?php

namespace App\Http\Requests\Crm;

use App\Rules\CrmImage;
use App\Scopes\AssignableCenterRole;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveMemberRequest extends ManageAccessRequest
{
    protected function prepareForValidation(): void
    {
        $login = $this->input('login');

        if (is_string($login)) {
            $this->merge(['login' => Str::lower(trim($login))]);
        }
    }

    public function rules(): array
    {
        $center = $this->route('center')->id;
        $rules = [
            'role_ids' => ['present', 'array', 'max:50'],
            'role_ids.*' => ['required', 'integer', 'distinct', Rule::exists('roles', 'id')->where('center_id', $center)->where('guard_name', 'web')->where(AssignableCenterRole::apply(...))],
            'branch_ids' => ['present', 'array', 'max:200'],
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::exists('branches', 'id')->where('center_id', $center)],
            'company_ids' => ['sometimes', 'array', 'max:50'],
            'company_ids.*' => ['required', 'integer', 'distinct', Rule::exists('companies', 'id')->where('center_id', $center)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'position' => ['sometimes', 'required', 'string', 'max:255'],
            'position_id' => ['sometimes', 'nullable', 'integer', Rule::exists('positions', 'id')->where('center_id', $center)],
            'hired_at' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'avatar' => ['bail', 'nullable', 'string', 'max:'.CrmImage::MAX_LENGTH, new CrmImage],
            ...$this->permissions(),
        ];

        $login = ['required', 'string', 'max:64', 'alpha_dash:ascii'];
        $password = ['bail', 'required', 'string', 'min:12', 'max:72', function (string $attribute, string $value, Closure $fail): void {
            if (strlen($value) > 72) {
                $fail('Parol 72 baytdan oshmasligi kerak.');
            }
        }];

        if ($this->routeIs('api.v1.crm.members.store')) {
            return [...$rules, 'name' => ['required', 'string', 'max:255'], 'login' => [...$login, Rule::unique('users', 'login')], 'password' => $password];
        }
        if ($this->routeIs('api.v1.crm.members.attach')) {
            return [...$rules, 'login' => $login];
        }

        return [...$rules, 'login' => ['sometimes', ...$login], 'password' => ['sometimes', ...$password]];
    }
}
