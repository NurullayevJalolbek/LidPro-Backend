<?php

namespace App\Http\Requests\Schedule;

class CancelLessonRequest extends ScheduleRequest
{
    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1']];
    }
}
