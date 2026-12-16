<?php

namespace App\Http\Requests;

use App\Enums\CenterPermission;
use App\Enums\PrivacyLanguage;
use App\Enums\RoleType;
use Illuminate\Foundation\Http\FormRequest;

class PrivacyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $center = $this->route('center');

        return $center ? $this->user()->can('access', [$center, CenterPermission::ManageAccess])
            : $this->user()->role_slug === RoleType::SuperAdmin;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = trim(strip_tags($value));
                $value = $value === '' ? null : $value;
            }
        });
        $this->replace($data);
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('head')) {
            return [];
        }
        $rules = [
            'organization' => 'required|string|max:200',
            'slug' => $this->route('center') ? ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D'] : 'exclude',
            'email' => 'present|nullable|required_without:phone|email|max:254',
            'phone' => ['present', 'nullable', 'required_without:email', 'string', 'regex:/^\\+?[0-9][0-9 ()-]{5,23}$/D'],
            'texts' => 'required|array:uz,ru,en',
        ];
        foreach (PrivacyLanguage::cases() as $language) {
            $key = "texts.{$language->value}";
            $rules[$key] = 'required|array:policy,deletion,retention';
            $rules["$key.policy"] = 'required|string|max:50000';
            $rules["$key.deletion"] = 'required|string|max:10000';
            $rules["$key.retention"] = 'required|string|max:1000';
        }

        return $rules;
    }
}
