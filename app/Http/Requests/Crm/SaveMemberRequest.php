<?php

namespace App\Http\Requests\Crm;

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
            'role_ids.*' => ['required', 'integer', 'distinct', Rule::exists('roles', 'id')->where('center_id', $center)->where('guard_name', 'web')],
            'branch_ids' => ['present', 'array', 'max:200'],
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::exists('branches', 'id')->where('center_id', $center)],
            ...$this->permissions(),
        ];

        $login = ['required', 'string', 'max:64', 'alpha_dash:ascii'];

        if ($this->routeIs('api.v1.crm.members.store')) {
            return [
                ...$rules,
                'name' => ['required', 'string', 'max:255'],
                'login' => [...$login, Rule::unique('users', 'login')],
                'phone' => ['nullable', 'string', 'max:32'],
                'password' => ['required', 'string', 'min:12', 'max:72', function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('Parol 72 baytdan oshmasligi kerak.');
                    }
                }],
            ];
        }

        return $this->routeIs('api.v1.crm.members.attach') ? [...$rules, 'login' => $login] : $rules;
    }
}
