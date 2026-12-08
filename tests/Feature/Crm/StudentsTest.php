<?php

namespace Tests\Feature\Crm;

use App\Enums\CenterPermission;
use App\Enums\RegionType;
use App\Models\BranchUser;
use App\Models\EducationCenter;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class StudentsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_profile_search_pagination_assignment_statistics_and_archive(): void
    {
        [$owner, $center] = $this->fixture();
        $branch = $center->branches()->create(['name' => 'First', 'address' => 'Address']);
        $otherBranch = $center->branches()->create(['name' => 'Second', 'address' => 'Address']);
        $path = $this->path($center);
        $this->getJson($path)->assertUnauthorized();
        $this->login($owner);
        $this->postJson($path, ['branch_id' => $branch->id])->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'last_name']);
        $input = ['branch_id' => $branch->id, 'first_name' => 'Aziza', 'last_name' => 'Alimova'];
        $this->postJson($path, [...$input, 'course_started_on' => '2026-02-30'])->assertUnprocessable()
            ->assertJsonValidationErrors('course_started_on');
        $id = $this->postJson($path, [...$input, 'pinfl' => '00000000000123', 'course_started_on' => '2026-09-15'])->assertCreated()
            ->assertJsonPath('data.course_started_on', '2026-09-15')
            ->assertJsonMissingPath('data.pinfl')->json('data.id');
        $this->assertNotSame('00000000000123', DB::table('students')->where('id', $id)->value('pinfl'));
        $this->postJson($path, [...$input, 'first_name' => 'Maryam'])->assertCreated();
        $this->getJson($path.'?per_page=1&page=2')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.id', $id);
        $this->getJson($path.'?search=Alimova%20Aziza')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$path/$id")->assertOk()->assertJsonPath('data.pinfl', '00000000000123')->assertJsonPath('data.course_started_on', '2026-09-15');
        $this->getJson("$path/999999")->assertNotFound();

        $group = $this->postJson("$path/groups", ['name' => 'Math A', 'branch_id' => $branch->id])->assertCreated()->json('data.id');
        $this->postJson("$path/groups", ['name' => 'Math A', 'branch_id' => $branch->id])->assertUnprocessable();
        $foreign = $this->postJson("$path/groups", ['name' => 'Math B', 'branch_id' => $otherBranch->id])->assertCreated()->json('data.id');
        $this->putJson("$path/$id/assignment", ['group_id' => $foreign])->assertUnprocessable()->assertJsonValidationErrors('group_id');
        $this->putJson("$path/$id/assignment", ['group_id' => $group])->assertOk()->assertJsonPath('data.group_name', 'Math A');
        $this->putJson("$path/$id", [...$input, 'branch_id' => $otherBranch->id])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->putJson("$path/$id", [...$input, 'status' => 'completed'])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson("$path/statistics")->assertOk()->assertJsonPath('data.statuses.completed', 1)->assertJsonPath('data.unassigned', 1);
        $this->postJson("$path/$id/archive")->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson($path.'?archived=1')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->putJson("$path/$id", $input)->assertConflict();
        $this->postJson("$path/$id/restore")->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_staff_only_see_their_branch_and_cannot_access_identity_documents_or_workbooks(): void
    {
        [$owner, $center] = $this->fixture();
        $branch = $center->branches()->create(['name' => 'Assigned', 'address' => 'Address']);
        $other = $center->branches()->create(['name' => 'Hidden', 'address' => 'Address']);
        [, $foreign] = $this->fixture();
        $member = User::factory()->create();
        $center->members()->attach($member);
        BranchUser::query()->create(['center_id' => $center->id, 'branch_id' => $branch->id, 'user_id' => $member->id]);
        setPermissionsTeamId($center->id);
        $member->givePermissionTo(CenterPermission::ViewStudents, CenterPermission::EditStudents);
        setPermissionsTeamId(null);
        $path = $this->path($center);
        $this->login($owner);
        $input = ['first_name' => 'Aziza', 'last_name' => 'Alimova', 'passport_number' => 'ZZ0000123'];
        $visible = $this->postJson($path, [...$input, 'branch_id' => $branch->id])->assertCreated()->json('data.id');
        $hidden = $this->postJson($path, [...$input, 'branch_id' => $other->id])->assertCreated()->json('data.id');
        $this->login($member);
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible);
        $this->getJson("$path/$visible")->assertOk()->assertJsonMissingPath('data.passport_number');
        $this->getJson("$path/$hidden")->assertNotFound();
        $this->getJson($this->path($foreign))->assertForbidden();
        $this->postJson($path, [...$input, 'branch_id' => $branch->id])->assertUnprocessable()->assertJsonValidationErrors('passport_number');
        $this->getJson("$path/export")->assertForbidden();
        $this->postJson("$path/$visible/archive")->assertOk();
    }

    public function test_xlsx_template_import_and_export_round_trip_with_atomic_failures(): void
    {
        [$owner, $center] = $this->fixture();
        $branch = $center->branches()->create(['name' => 'First', 'address' => 'Address']);
        $this->login($owner);
        $path = $this->path($center);
        $this->postJson("$path/import")->assertUnprocessable()->assertJsonValidationErrors('file');
        $province = Region::query()->forceCreate(['name' => 'Alpha', 'code' => '9101', 'type' => RegionType::Province->value]);
        $district = Region::query()->forceCreate(['name' => 'Beta', 'code' => '9102', 'type' => RegionType::District->value, 'region_id' => $province->id]);
        $foreignProvince = Region::query()->forceCreate(['name' => 'Gamma', 'code' => '9103', 'type' => RegionType::Province->value]);
        $foreignDistrict = Region::query()->forceCreate(['name' => 'Delta', 'code' => '9104', 'type' => RegionType::District->value, 'region_id' => $foreignProvince->id]);

        $template = $this->get("$path/template")->assertOk()->assertDownload('oquvchilar-shablon.xlsx');
        $file = $template->baseResponse->getFile()->getPathname();
        [$header] = $rows = $this->readRows($file);
        $this->assertSame(['Filial *', 'Ismi *', 'Familiyasi *', 'Viloyat', 'Shahar yoki tuman'], $header->toArray());
        $this->assertCount(1, $rows);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('sqref="E2:E501"', $sheet);
        $this->assertStringContainsString('MATCH($D2,LidProRegions,0)', $sheet);
        $this->assertStringContainsString('Madina', $zip->getFromName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('LidProDistricts1', $zip->getFromName('xl/workbook.xml'));
        $zip->close();
        $this->post("$path/import", ['file' => UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($file))],
            ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');
        unlink($file);

        $validRow = ["First [$branch->id]", 'Aziza', 'Alimova', "Alpha [$province->id]", "Beta [$district->id]"];
        $workbook = $this->makeUpload($header, $validRow, [999999, 'Maria', 'Karimova']);
        $this->post("$path/import", ['file' => $workbook], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file.3');
        $workbook = $this->makeUpload($header, $validRow, [$branch->id, 'Maria', 'Karimova', $province->id, $foreignDistrict->id]);
        $this->post("$path/import", ['file' => $workbook], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file.3');
        $this->assertDatabaseCount('students', 0);

        $workbook = $this->makeUpload($header, $validRow);
        $this->post("$path/import", ['file' => $workbook], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.created', 1);
        $this->assertDatabaseHas('students', ['first_name' => 'Aziza', 'region_id' => $province->id, 'locality_id' => $district->id]);
        $workbook = $this->makeUpload($header, $validRow);
        $this->post("$path/import", ['file' => $workbook], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file.2');
        $this->postJson($path, ['branch_id' => $branch->id, 'first_name' => '=1+1', 'last_name' => 'Excel literal'])->assertCreated();
        $export = $this->get("$path/export")->assertOk()->assertDownload('oquvchilar.xlsx');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($export->baseResponse->getFile()->getPathname()));
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('=1+1', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        $zip->close();
        @unlink($export->baseResponse->getFile()->getPathname());
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();

        return [$owner, $owner->ownedCenters()->create(['name' => 'Student center'])];
    }

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('students-test')->plainTextToken);
    }

    private function path(EducationCenter $center): string
    {
        return "/api/v1/centers/{$center->id}/students";
    }

    private function readRows(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                return iterator_to_array($sheet->getRowIterator(), false);
            }

            return [];
        } finally {
            $reader->close();
        }
    }

    private function makeUpload(Row $header, array ...$rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test-student-');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow($header);
        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(fn (mixed $value) => new StringCell((string) $value, null), $row)));
        }
        $writer->close();
        $file = UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($path));
        unlink($path);

        return $file;
    }
}
