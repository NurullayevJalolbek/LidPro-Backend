<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $username = $this->input('login', $this->input('username'));

        if (is_string($username)) {
            $this->merge(['username' => Str::lower(trim($username))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'username' => ['bail', 'required', 'string', 'max:64', 'alpha_dash:ascii'],
            'password' => ['bail', 'required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.required' => 'Loginni kiriting.',
            'username.string' => 'Loginni to‘g‘ri kiriting.',
            'username.max' => 'Login 64 belgidan oshmasligi kerak.',
            'username.alpha_dash' => 'Loginda faqat lotin harflari, raqam, chiziqcha yoki pastki chiziq ishlatiladi.',
            'password.required' => 'Parolingizni kiriting.',
            'password.string' => 'Parol matn ko‘rinishida bo‘lishi kerak.',
        ];
    }
}
