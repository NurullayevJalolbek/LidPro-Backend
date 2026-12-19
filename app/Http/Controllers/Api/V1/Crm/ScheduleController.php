<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Http\Requests\Schedule\CancelLessonRequest;
use App\Http\Requests\Schedule\LessonRequest;
use App\Http\Requests\Schedule\ResourceRequest;
use App\Http\Requests\Schedule\ScheduleRequest;
use App\Services\Schedule\ScheduleContract;
use Illuminate\Http\JsonResponse;

class ScheduleController
{
    public function __construct(private ScheduleContract $schedule) {}

    public function index(ScheduleRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->schedule->week($request->route('center'), $request->user(), $request->validated())]);
    }

    public function resource(ResourceRequest $request): JsonResponse
    {
        return response()->json(['data' => ['id' => $this->schedule->resource($request->route('center'), $request->user(), $request->validated())]]);
    }

    public function lesson(LessonRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->schedule->lesson($request->route('center'), $request->user(), $request->validated())]);
    }

    public function cancel(CancelLessonRequest $request): JsonResponse
    {
        $this->schedule->cancel($request->route('center'), $request->user(), (int) $request->route('lesson'), $request->integer('version'));

        return response()->json(['data' => ['cancelled' => true]]);
    }
}
