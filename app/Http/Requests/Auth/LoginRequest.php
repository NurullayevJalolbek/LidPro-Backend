<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'max:255', 'email'],
            'password' => ['bail', 'required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Email manzilingizni kiriting.',
            'email.string' => 'Email manzilini to‘g‘ri kiriting.',
            'email.max' => 'Email manzili 255 belgidan oshmasligi kerak.',
            'email.email' => 'Email manzilini to‘g‘ri kiriting.',
            'password.required' => 'Parolingizni kiriting.',
            'password.string' => 'Parol matn ko‘rinishida bo‘lishi kerak.',
        ];
    }
}
