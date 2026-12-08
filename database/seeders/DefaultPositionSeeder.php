<?php

namespace Database\Seeders;

use App\Enums\DefaultPosition;
use App\Models\EducationCenter;
use Illuminate\Database\Seeder;

class DefaultPositionSeeder extends Seeder
{
    public function run(): void
    {
        EducationCenter::query()->eachById($this->forCenter(...));
    }

    public function forCenter(EducationCenter $center): void
    {
        foreach (DefaultPosition::cases() as $position) {
            $center->positions()->firstOrCreate(['name' => $position->value], ['type' => $position->type()]);
        }
    }
}
