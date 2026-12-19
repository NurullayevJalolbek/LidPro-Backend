<?php

namespace App\Http\Requests\Schedule;

class LessonRequest extends ScheduleRequest
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'integer', 'min:1'],
            'version' => ['required_with:id', 'integer', 'min:1'],
            'branch_id' => ['required', 'integer', 'min:1'],
            'room_id' => ['required', 'integer', 'min:1'],
            'group_id' => ['required', 'integer', 'min:1'],
            'teacher_id' => ['required', 'integer', 'min:1'],
            'subject' => ['required', 'string', 'max:80'],
            'day' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'integer', 'between:0,1425', 'multiple_of:15'],
            'end' => ['required', 'integer', 'between:15,1440', 'multiple_of:15', 'gt:start'],
            'weeks' => ['sometimes', 'prohibits:id', 'integer', 'between:1,16'],
            'weekdays' => ['sometimes', 'prohibits:id', 'list', 'array', 'min:1', 'max:7'],
            'weekdays.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ];
    }
}
