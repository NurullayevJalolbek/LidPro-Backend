<?php

namespace App\Http\Requests\Students;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access', [$this->route('center'), CenterPermission::EditStudents]);
    }

    public function rules(): array
    {
        $center = $this->route('center');

        return StudentFields::rules($center, $this->user(), Gate::allows('access', [$center, CenterPermission::StudentDocuments]));
    }

    public function after(): array
    {
        return [StudentFields::locality(...)];
    }
}
