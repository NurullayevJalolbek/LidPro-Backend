<?php

namespace App\Http\Requests\Schedule;

use App\Enums\ScheduleResource;
use Illuminate\Validation\Rule;

class ResourceRequest extends ScheduleRequest
{
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'min:1'],
            'id' => ['sometimes', 'integer', 'min:1'],
            'kind' => ['required', Rule::enum(ScheduleResource::class)],
            'name' => ['required', 'string', 'max:80'],
            'capacity' => [Rule::requiredIf($this->input('kind') === ScheduleResource::Room->value), 'integer', 'between:1,1000'],
            'equipment' => ['nullable', 'string', 'max:150'],
        ];
    }
}
