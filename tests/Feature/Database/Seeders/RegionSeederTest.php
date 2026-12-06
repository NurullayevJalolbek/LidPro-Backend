<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\RegionType;
use App\Models\Region;
use Database\Seeders\RegionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegionSeederTest extends TestCase
{
    use DatabaseMigrations;

    public function test_it_seeds_the_complete_uzbekistan_region_hierarchy(): void
    {
        $this->seed(RegionSeeder::class);

        $this->assertSame(14, Region::query()->whereNull('region_id')->count());
        $this->assertSame(12, Region::query()->where('type', RegionType::Province)->count());
        $this->assertSame(177, Region::query()->where('type', RegionType::District)->count());
        $this->assertSame(120, Region::query()->where('type', RegionType::City)->count());

        $capital = Region::query()->where('code', '1726')->firstOrFail();
        $this->assertSame(12, $capital->children()->where('type', RegionType::District)->count());
        $this->assertNull($capital->parent);
        $this->assertSame('1733221', Region::query()->where('code', '1733221501')->firstOrFail()->parent->code);
        $this->assertSame('1714401', Region::query()->where('code', '1714401367')->firstOrFail()->parent->code);
        $this->assertSame('1727407', Region::query()->where('code', '1727407505')->firstOrFail()->parent->code);

        $province = Region::query()->where('code', '1703')->firstOrFail();
        $district = Region::query()->where('code', '1703202')->firstOrFail();
        $this->assertSame($province->id, $district->region_id);
        $this->assertSame(RegionType::District, $district->type);
        $this->assertTrue($district->parent->is($province));
    }

    public function test_it_can_be_run_again_without_changing_region_ids_or_duplicating_rows(): void
    {
        $this->seed(RegionSeeder::class);
        $original = Region::query()->orderBy('code')->pluck('id', 'code')->all();

        Region::query()->where('code', '1726')->update(['name' => 'Old Name']);
        $this->seed(RegionSeeder::class);

        $this->assertSame($original, Region::query()->orderBy('code')->pluck('id', 'code')->all());
        $this->assertDatabaseHas('regions', ['code' => '1726', 'name' => 'Toshkent shahri']);
    }

    public function test_migration_converts_existing_parent_codes_without_changing_ids(): void
    {
        $migration = require database_path('migrations/2026_12_06_170000_link_regions_by_id.php');
        $migration->down();

        $provinceId = DB::table('regions')->insertGetId([
            'code' => '1703', 'name' => 'Andijon viloyati', 'type' => RegionType::Province->value,
        ]);
        $districtId = DB::table('regions')->insertGetId([
            'code' => '1703202', 'name' => 'Oltinko‘l tumani', 'type' => RegionType::District->value, 'parent_code' => '1703',
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('regions', 'parent_code'));
        $this->assertDatabaseHas('regions', ['id' => $provinceId, 'region_id' => null]);
        $this->assertDatabaseHas('regions', ['id' => $districtId, 'region_id' => $provinceId]);
        $this->assertDatabaseCount('regions', 2);

        $migration->down();
        $this->assertDatabaseHas('regions', ['id' => $districtId, 'parent_code' => '1703']);
        $migration->up();
    }
}
