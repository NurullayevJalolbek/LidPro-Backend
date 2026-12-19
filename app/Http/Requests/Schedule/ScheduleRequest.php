<?php

namespace App\Http\Requests\Schedule;

use App\Enums\CenterPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $center = $this->route('center');

        return Gate::allows('access', [$center, CenterPermission::ManageSchedule])
            || ($this->isMethod('GET') && Gate::allows('access', [$center, CenterPermission::ViewSchedule]));
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['sometimes', 'integer', 'min:1'],
            'day' => ['sometimes', 'date_format:Y-m-d'],
        ];
    }
}
