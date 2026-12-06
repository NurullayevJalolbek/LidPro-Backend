<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = require __DIR__.'/data/uzbekistan-regions.php';

        $regions = collect($catalog)->flatMap(function (array $group): array {
            [$type, $entries] = $group;

            return array_map(
                fn (array $entry): array => [...$entry, $type->value],
                $entries,
            );
        })->groupBy(fn (array $entry): int => strlen($entry[0]))->sortKeys();

        DB::transaction(function () use ($regions): void {
            $idsByCode = [];

            foreach ($regions as $level) {
                $rows = $level->map(function (array $entry) use ($idsByCode): array {
                    [$code, $name, $parentCode, $type] = $entry;

                    return [
                        'code' => $code,
                        'name' => $name,
                        'region_id' => $parentCode === null ? null : ($idsByCode[$parentCode]
                            ?? throw new LogicException("Region {$code} has an unknown parent code {$parentCode}.")),
                        'type' => $type,
                    ];
                });

                Region::query()->upsert($rows->all(), ['code'], ['name', 'region_id', 'type']);
                $idsByCode += Region::query()->whereIn('code', $rows->pluck('code'))->pluck('id', 'code')->all();
            }
        });
    }
}
