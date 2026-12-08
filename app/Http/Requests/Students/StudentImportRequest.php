<?php

namespace App\Http\Requests\Students;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StudentImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::StudentWorkbook]);
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:xlsx', 'max:5120']];
    }
}
