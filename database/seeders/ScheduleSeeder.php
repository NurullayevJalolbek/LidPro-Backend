<?php

namespace Database\Seeders;

use App\Enums\DefaultPosition;
use App\Enums\RoleType;
use App\Enums\ScheduleResource;
use App\Models\Student;
use App\Models\User;
use App\Services\Crm\CenterAccessContract;
use App\Services\Crm\CenterTeam;
use App\Services\Schedule\ScheduleContract;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ScheduleSeeder extends Seeder
{
    private const COURSES = [
        ['Ingliz tili', 'IELTS', 'Malika Karimova', DefaultPosition::EnglishTeacher],
        ['Matematika', 'MATH', 'Sardor Aliyev', DefaultPosition::MathematicsTeacher],
        ['Rus tili', 'RUS', 'Nilufar Saidova', DefaultPosition::RussianTeacher],
        ['Biologiya', 'BIO', 'Lola Ismoilova', DefaultPosition::BiologyTeacher],
        ['Ingliz tili', 'Kids', 'Jasur Salimov', DefaultPosition::EnglishTeacher],
        ['Algebra', 'ALG', 'Umida Latipova', DefaultPosition::MathematicsTeacher],
    ];

    public function run(ScheduleContract $service, CenterTeam $team, CenterAccessContract $access): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('ScheduleSeeder faqat sinov muhiti uchun.');
        }
        $owner = User::query()->where('login', RoleType::Admin->value)->firstOrFail();
        $center = $owner->ownedCenters()->sole();
        $team->run($center, $owner, function () use ($owner, $center, $access, $service): void {
            DB::transaction(function () use ($owner, $center, $access, $service): void {
                app(DefaultPositionSeeder::class)->forCenter($center);
                $branches = [];
                foreach (['Yunusobod', 'Chilonzor'] as $name) {
                    $branches[] = $center->branches()->firstOrCreate(['name' => "$name · Demo"], ['address' => "Toshkent, $name"])->id;
                }
                $teachers = [];
                foreach (self::COURSES as $index => [, , $name, $position]) {
                    $login = "schedule-demo-{$center->id}-$index";
                    $user = $center->members()->where('login', $login)->first() ?? $access->createMember($center, [
                        'login' => $login, 'name' => $name, 'password' => Str::password(32),
                        'position_id' => $center->positions()->where('name', $position->value)->sole()->id,
                        'branch_ids' => $branches, 'role_ids' => [], 'permissions' => [],
                    ]);
                    $teachers[] = $user->staffProfiles()->where('center_id', $center->id)->sole()->id;
                }
                $monday = CarbonImmutable::now('Asia/Tashkent')->startOfWeek(CarbonImmutable::MONDAY);
                foreach ($branches as $b => $branch) {
                    $scope = ['branch_id' => $branch];
                    $data = $service->week($center, $owner, $scope);
                    if ($data['rooms']->isNotEmpty()) {
                        continue;
                    }
                    foreach (['101', '102', '103', '201', '202', '203'] as $i => $name) {
                        if ($b && $i >= 3) {
                            break;
                        }
                        $room = $service->resource($center, $owner, $scope + [
                            'kind' => ScheduleResource::Room->value, 'name' => $name,
                            'capacity' => [16, 14, 20, 12, 18, 16][$i], 'equipment' => ['Proyektor', 'Smart doska', 'Laboratoriya'][$i % 3],
                        ]);
                        foreach ([480, 600, 720, 840, 960, 1080] as $k => $slot) {
                            if (($i + $k) % 3 === 2 || ($b && $k % 2)) {
                                continue;
                            }
                            $t = ($i + $k + ($b ? 2 : 0)) % 6;
                            if ($b) {
                                // Use the teachers who are free in this time slot at the first branch.
                                if ($i === 2) {
                                    continue;
                                }
                                $t = 2 + 3 * $i;
                            }
                            [$subject, $code] = self::COURSES[$t];
                            $group = $service->resource($center, $owner, $scope + [
                                'kind' => ScheduleResource::Group->value, 'name' => $code.'-'.(10 + $i * 6 + $k),
                            ]);
                            $rows = [];
                            foreach (range(1, 7 + ($i + $k) % 6) as $n) {
                                $rows[] = ['center_id' => $center->id, 'branch_id' => $branch, 'student_group_id' => $group,
                                    'first_name' => ['Aziza', 'Madina', 'Aziz', 'Jasur', 'Malika', 'Oybek'][$n % 6],
                                    'last_name' => "Demo-$group-$n", 'created_at' => now(), 'updated_at' => now()];
                            }
                            Student::query()->insert($rows);
                            $start = $slot + (($i + $k) % 2) * 30;
                            $service->lesson($center, $owner, $scope + [
                                'room_id' => $room, 'group_id' => $group, 'teacher_id' => $teachers[$t],
                                'subject' => $subject, 'day' => $monday->subWeek()->toDateString(),
                                'start' => $start, 'end' => $start + 90, 'weeks' => 6,
                                'weekdays' => ($i + $k) % 2 ? [1, 3, 5, 6, 7] : [1, 2, 4, 6, 7],
                            ]);
                        }
                    }
                }
            });
        });
    }
}
