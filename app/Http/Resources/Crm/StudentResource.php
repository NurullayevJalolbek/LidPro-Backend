<?php

namespace App\Http\Resources\Crm;

use App\Enums\CenterPermission;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/** @mixin Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            ...$this->resource->only(['id', 'branch_id', 'student_group_id', 'first_name', 'last_name', 'middle_name', 'phone',
                'birth_date', 'gender', 'nationality', 'status', 'archived_at', 'admission_year', 'region_id', 'locality_id',
                'guardian_name', 'created_at']),
            'branch_name' => $this->branch?->name,
            'group_name' => $this->group?->name,
            'region_name' => $this->province?->name,
            'locality_name' => $this->locality?->name,
            'birth_date' => $this->birth_date?->toDateString(),
            'course_started_on' => $this->course_started_on?->toDateString(),
        ];

        if ($request->routeIs('*.students.show')) {
            $data += $this->resource->only(['second_phone', 'address', 'guardian_relationship', 'guardian_phone', 'note']);
            if (Gate::allows('access', [$request->route('center'), CenterPermission::StudentDocuments])) {
                $data += $this->resource->only(Student::DOCUMENTS);
            }
        }

        return $data;
    }
}
