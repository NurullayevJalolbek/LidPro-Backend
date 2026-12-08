<?php

namespace App\Http\Controllers\Api\V1\Crm;

use App\Enums\CenterPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\SaveStudentRequest;
use App\Http\Requests\Students\StudentAssignmentRequest;
use App\Http\Requests\Students\StudentImportRequest;
use App\Http\Requests\Students\StudentListRequest;
use App\Http\Resources\Crm\StudentResource;
use App\Services\Students\StudentContract;
use App\Services\Students\StudentWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function __construct(private StudentContract $students, private StudentWorkbook $workbook) {}

    public function index(StudentListRequest $request): AnonymousResourceCollection
    {
        return StudentResource::collection($this->students->list($request->route('center'), $request->user(), $request->validated()));
    }

    public function options(Request $request): JsonResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewStudents]);

        return response()->json(['data' => $this->students->options($center, $request->user())]);
    }

    public function statistics(StudentListRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->students->statistics($request->route('center'), $request->user(), $request->validated())]);
    }

    public function show(Request $request): StudentResource
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::ViewStudents]);

        return new StudentResource($this->students->find($center, $request->user(), (int) $request->route('student')));
    }

    public function save(SaveStudentRequest $request): StudentResource
    {
        $student = $request->route('student');

        return new StudentResource($this->students->save($request->route('center'), $request->user(), $request->validated(), $student === null ? null : (int) $student));
    }

    public function archive(Request $request): StudentResource
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::EditStudents]);

        return new StudentResource($this->students->archive($center, $request->user(), (int) $request->route('student'), $request->routeIs('*.students.archive')));
    }

    public function createGroup(StudentAssignmentRequest $request): JsonResponse
    {
        $group = $this->students->createGroup($request->route('center'), $request->validated());

        return response()->json(['data' => $group->only(['id', 'name', 'branch_id'])], 201);
    }

    public function assign(StudentAssignmentRequest $request): StudentResource
    {
        return new StudentResource($this->students->assign($request->route('center'), $request->user(), (int) $request->route('student'), $request->validated('group_id')));
    }

    public function import(StudentImportRequest $request): JsonResponse
    {
        $count = $this->workbook->import($request->route('center'), $request->user(), $request->file('file')->getPathname());

        return response()->json(['data' => ['created' => $count]], 201);
    }

    public function template(Request $request): BinaryFileResponse
    {
        $center = $request->route('center');
        Gate::authorize('access', [$center, CenterPermission::StudentWorkbook]);

        return $this->workbook->download($this->students->options($center, $request->user()));
    }

    public function export(StudentListRequest $request): BinaryFileResponse
    {
        $center = $request->route('center');

        return $this->workbook->download(
            $this->students->options($center, $request->user()),
            $this->students->export($center, $request->user(), $request->validated()),
        );
    }
}
