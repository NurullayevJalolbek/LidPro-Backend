<?php

namespace App\Services\Schedule;

use App\Enums\PositionType;
use App\Enums\ScheduleResource;
use App\Enums\StudentStatus;
use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\Classroom;
use App\Models\EducationCenter;
use App\Models\Lesson;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Scopes\BranchScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleService implements ScheduleContract
{
    private function branches(EducationCenter $center, User $user): Builder
    {
        return BranchScope::apply(Branch::query(), $center, $user, 'id')->where('is_active', true);
    }

    private function teachers(EducationCenter $center, int $branch): Builder
    {
        return Staff::query()->where('center_id', $center->id)->where('is_active', true)
            ->whereHas('positionRecord', fn (Builder $q) => $q->where('type', PositionType::Teacher))
            ->whereIn('user_id', BranchUser::query()->select('user_id')->where('center_id', $center->id)->where('branch_id', $branch))
            ->whereIn('user_id', $center->members()->select('users.id')->wherePivot('is_active', true)->where('users.is_active', true)->getQuery());
    }

    private function sizes(int $branch): Builder
    {
        return Student::query()->where('branch_id', $branch)->whereNull('archived_at')
            ->where('is_active', true)->where('status', StudentStatus::Active)->whereNotNull('student_group_id');
    }

    public function week(EducationCenter $center, User $user, array $input): array
    {
        $branches = $this->branches($center, $user)->orderBy('id')->get(['id', 'name']);
        $branch = (int) ($input['branch_id'] ?? $branches->first()?->id);
        abort_if($branch && ! $branches->contains($branch), 404);
        $date = CarbonImmutable::parse($input['day'] ?? 'today', 'Asia/Tashkent');
        $monday = $date->startOfWeek(CarbonImmutable::MONDAY);
        $sizes = $this->sizes($branch)->groupBy('student_group_id')->selectRaw('student_group_id, count(*) as total')->pluck('total', 'student_group_id');

        return [
            'branches' => $branches,
            'branch_id' => $branch ?: null,
            'day' => $date->toDateString(),
            'monday' => $monday->toDateString(),
            'rooms' => Classroom::query()->where('branch_id', $branch)->orderBy('name')->get(['id', 'name', 'capacity', 'equipment']),
            'groups' => StudentGroup::query()->where('branch_id', $branch)->orderBy('name')->get(['id', 'name'])
                ->map(fn ($group) => [...$group->only(['id', 'name']), 'size' => (int) ($sizes[$group->id] ?? 0)]),
            'teachers' => $this->teachers($center, $branch)->orderBy('name')->get(['id', 'name', 'position']),
            'lessons' => Lesson::query()->where('branch_id', $branch)->whereBetween('day', [$monday->toDateString(), $monday->addDays(6)->toDateString()])
                ->orderBy('day')->orderBy('start')->get(['id', 'version', 'day', 'start', 'end', 'room_id', 'group_id', 'teacher_id', 'subject']),
        ];
    }

    private function lock(EducationCenter $center, User $user, int $branch): array
    {
        // Serialize all branches because a teacher can work in more than one.
        EducationCenter::query()->whereKey($center->id)->lockForUpdate()->firstOrFail();
        $this->branches($center, $user)->findOrFail($branch);

        return ['center_id' => $center->id, 'branch_id' => $branch];
    }

    public function resource(EducationCenter $center, User $user, array $input): int
    {
        return DB::transaction(function () use ($center, $user, $input) {
            $scope = $this->lock($center, $user, $input['branch_id']);
            $room = $input['kind'] === ScheduleResource::Room->value;
            $query = ($room ? Classroom::query() : StudentGroup::query())->where($scope);
            $record = isset($input['id']) ? (clone $query)->findOrFail($input['id']) : $query->make($scope);
            if ($query->where('name', $input['name'])->when($record->exists, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                throw ValidationException::withMessages(['name' => 'Filialda bu nom allaqachon mavjud.']);
            }
            if ($room && $record->exists) {
                $groups = Lesson::query()->where('room_id', $record->id)->whereDate('day', '>=', now('Asia/Tashkent')->toDateString())->select('group_id');
                if ($this->sizes($input['branch_id'])->whereIn('student_group_id', $groups)->groupBy('student_group_id')->havingRaw('COUNT(*) > ?', [$input['capacity']])->exists()) {
                    throw ValidationException::withMessages(['capacity' => 'Rejadagi guruhlar uchun bu sig‘im yetmaydi.']);
                }
            }
            $record->fill(Arr::only($input, $room ? ['name', 'capacity', 'equipment'] : ['name']))->save();

            return $record->id;
        });
    }

    private function dates(array $input): array
    {
        $day = CarbonImmutable::parse($input['day']);
        $days = $input['weekdays'] ?? [$day->dayOfWeekIso];
        if (! in_array($day->dayOfWeekIso, $days)) {
            throw ValidationException::withMessages(['weekdays' => 'Boshlanish kunini ham tanlang.']);
        }
        $dates = [];
        for ($i = 0; $i < 7 * ($input['weeks'] ?? 1); $i++) {
            $date = $day->addDays($i);
            if (in_array($date->dayOfWeekIso, $days)) {
                $dates[] = $date->toDateString();
            }
        }

        return $dates;
    }

    public function lesson(EducationCenter $center, User $user, array $input): array
    {
        return DB::transaction(function () use ($center, $user, $input) {
            $scope = $this->lock($center, $user, $input['branch_id']);
            $lesson = isset($input['id']) ? Lesson::query()->where($scope)->findOrFail($input['id']) : null;
            abort_if($lesson && $lesson->version !== (int) $input['version'], 409, 'Dars o‘zgargan. Jadvalni yangilang.');
            $room = Classroom::query()->where($scope)->findOrFail($input['room_id']);
            StudentGroup::query()->where($scope)->findOrFail($input['group_id']);
            $this->teachers($center, $input['branch_id'])->findOrFail($input['teacher_id']);
            if ($this->sizes($input['branch_id'])->where('student_group_id', $input['group_id'])->count() > $room->capacity) {
                throw ValidationException::withMessages(['room_id' => 'Xonada guruh uchun yetarli joy yo‘q.']);
            }
            $dates = $this->dates($input);
            $conflict = Lesson::query()->where('center_id', $center->id)->whereIn('day', $dates)
                ->when($lesson, fn ($q) => $q->whereKeyNot($lesson->id))
                ->where('start', '<', $input['end'])->where('end', '>', $input['start'])
                ->where(fn ($q) => $q->where('room_id', $input['room_id'])->orWhere('group_id', $input['group_id'])
                    ->orWhere('teacher_id', $input['teacher_id']))->orderBy('day')->first();
            if ($conflict) {
                foreach (['room_id' => 'Xona', 'group_id' => 'Guruh', 'teacher_id' => 'O‘qituvchi'] as $key => $label) {
                    if ((int) $input[$key] === $conflict->$key) {
                        throw ValidationException::withMessages([$key => "$label $conflict->day kuni shu vaqtda band."]);
                    }
                }
            }
            $values = $scope + Arr::only($input, ['room_id', 'teacher_id', 'group_id', 'subject', 'start', 'end']);
            $ids = [];
            foreach ($dates as $date) {
                $entry = $lesson ?? new Lesson;
                if ($lesson) {
                    $entry->version++;
                }
                $entry->fill($values + ['day' => $date])->save();
                $ids[] = $entry->id;
            }

            return ['ids' => $ids];
        });
    }

    public function cancel(EducationCenter $center, User $user, int $id, int $version): void
    {
        DB::transaction(function () use ($center, $user, $id, $version): void {
            $entry = BranchScope::apply(Lesson::query(), $center, $user)->lockForUpdate()->findOrFail($id);
            abort_if($entry->version !== $version, 409);
            $entry->delete();
        });
    }
}
