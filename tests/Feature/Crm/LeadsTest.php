<?php

namespace Tests\Feature\Crm;

use App\Enums\CenterPermission;
use App\Models\BranchUser;
use App\Models\MetaLeadConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LeadsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HOOK = '/api/v1/webhooks/meta/leads';

    public function test_workflow_limits_results_and_mutations_to_the_correct_work_space_and_branch(): void
    {
        [$owner, $center, $branch, $path] = $this->fixture();
        $second = $center->branches()->create(['name' => 'Second', 'address' => 'Address']);
        $this->getJson("$path/leads/options")->assertUnauthorized();
        $this->login($owner);
        $pipeline = $this->getJson("$path/leads/options")->assertOk()->assertJsonCount(5, 'data.stages')->json('data.pipelines.0.id');
        $this->postJson("$path/leads/pipelines", ['name' => 'Summer', 'stage_labels' => ['inbox' => 'Incoming']])
            ->assertCreated()->assertJsonPath('data.stage_labels.inbox', 'Incoming');
        $this->postJson("$path/leads/pipelines", ['name' => 'Summer'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("$path/leads/pipelines/$pipeline", ['name' => 'LidPro'])->assertOk()->assertJsonPath('data.name', 'LidPro');
        $this->putJson("$path/leads/pipelines/999999", ['name' => 'Missing'])->assertNotFound();
        $this->postJson("$path/leads", [])->assertUnprocessable()->assertJsonValidationErrors(['pipeline_id', 'branch_id', 'name', 'stage']);
        $record = ['pipeline_id' => $pipeline, 'branch_id' => $branch->id, 'name' => 'Aziza Sample', 'stage' => 'inbox'];
        $id = $this->postJson("$path/leads", $record)->assertCreated()->assertJsonPath('data.source', 'manual')->json('data.id');
        $hidden = $this->postJson("$path/leads", [...$record, 'name' => 'Other', 'branch_id' => $second->id])->assertCreated()->json('data.id');
        $this->getJson("$path/leads?pipeline_id=$pipeline&search=Aziza")->assertOk()->assertJsonPath('data.0.total', 1);
        $this->getJson("$path/leads?pipeline_id=$pipeline&view=list&per_page=1&page=2")->assertOk()->assertJsonPath('meta.from', 2);

        $member = User::factory()->create();
        $center->members()->attach($member);
        BranchUser::query()->create(['center_id' => $center->id, 'branch_id' => $branch->id, 'user_id' => $member->id]);
        setPermissionsTeamId($center->id);
        $member->givePermissionTo(CenterPermission::ViewLeads, CenterPermission::ManageLeads);
        setPermissionsTeamId(null);
        $this->login($member);
        $this->getJson("$path/lead-integrations/meta")->assertForbidden();
        $this->getJson("$path/leads?pipeline_id=$pipeline&view=list")->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("$path/leads/$hidden")->assertNotFound();
        $this->postJson("$path/leads/$hidden/accept")->assertNotFound();
        $this->postJson("$path/leads/$id/accept")->assertOk()->assertJsonPath('data.assignee_id', $member->id)->assertJsonPath('data.stage', 'contact');
        $this->postJson("$path/leads/$id/accept")->assertConflict();
        $this->patchJson("$path/leads/$id/stage", ['stage' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('stage');
        $this->patchJson("$path/leads/$id/stage", ['stage' => 'won'])->assertOk()->assertJsonPath('data.stage', 'won');
        $this->putJson("$path/leads/$id", [...$record, 'branch_id' => $second->id])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->postJson("$path/leads/$id/archive")->assertOk();
        $this->getJson("$path/leads?pipeline_id=$pipeline&view=list&archived=1")->assertOk()->assertJsonPath('data.0.id', $id);
        $this->postJson("$path/leads/$id/restore")->assertOk()->assertJsonPath('data.archived_at', null);

        [, , , $foreign] = $this->fixture();
        $this->getJson("$foreign/leads/options")->assertForbidden();
    }

    public function test_meta_connections_verify_tokens_and_import_signed_deliveries_once(): void
    {
        $this->configureMeta();
        [$owner, $center, $branch, $path] = $this->fixture();
        [$other, , $otherBranch, $otherPath] = $this->fixture();

        $this->get(self::HOOK.'?hub.mode=subscribe&hub.verify_token=verify-key&hub.challenge=129')->assertOk()->assertContent('129');
        $this->get(self::HOOK.'?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=129')->assertForbidden();
        $this->postJson(self::HOOK, ['object' => 'page'])->assertForbidden();
        $this->postJson("$path/lead-integrations/meta", [])->assertUnauthorized();

        Http::preventStrayRequests();
        Http::fake([
            'https://graph.facebook.com/*/debug_token*' => Http::response(['data' => [
                'is_valid' => true, 'app_id' => '900', 'type' => 'PAGE', 'scopes' => ['leads_retrieval', 'pages_manage_metadata'],
            ]]),
            'https://graph.facebook.com/*/me?*' => Http::response(['id' => '100', 'name' => 'LidPro Demo']),
            'https://graph.facebook.com/*/201?*' => Http::response(['id' => '201', 'page_id' => '100']),
            'https://graph.facebook.com/*/100/subscribed_apps' => Http::response(['success' => true]),
            'https://graph.facebook.com/*/701?*' => Http::response([
                'id' => '701', 'form_id' => '201', 'platform' => 'ig', 'created_time' => '2026-12-08T00:00:00+0000',
                'field_data' => [['name' => 'full_name', 'values' => ['Integration Test']],
                    ['name' => 'phone_number', 'values' => ['+998000000000']], ['name' => 'course', 'values' => ['Mathematics']]],
            ]),
        ]);

        $this->login($owner);
        $settings = "$path/lead-integrations/meta";
        $pipeline = $this->getJson($settings)->assertOk()->assertJsonPath('data.configured', true)->json('data.pipelines.0.id');
        $input = ['page_id' => '100', 'page_token' => 'page-token-fixture', 'form_id' => '201',
            'pipeline_id' => $pipeline, 'branch_id' => $branch->id];
        $this->postJson($settings, [...$input, 'page_id' => '102'])->assertUnprocessable()->assertJsonValidationErrors('page_token');
        $this->postJson($settings, [...$input, 'branch_id' => 99999])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $id = $this->postJson($settings, $input)->assertOk()->assertJsonMissingPath('data.connections.0.page_token')->json('data.connections.0.id');
        $this->assertNotSame($input['page_token'], DB::table('meta_lead_connections')->where('id', $id)->value('page_token'));
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/100/subscribed_apps') && $request['subscribed_fields'] === 'leadgen');
        $this->login($other);
        $this->deleteJson("$otherPath/lead-integrations/meta/$id")->assertNotFound();
        $otherPipeline = $this->getJson("$otherPath/lead-integrations/meta")->assertOk()->json('data.pipelines.0.id');
        $this->postJson("$otherPath/lead-integrations/meta", [...$input, 'pipeline_id' => $otherPipeline, 'branch_id' => $otherBranch->id])
            ->assertUnprocessable()->assertJsonValidationErrors('page_id');
        $this->login($owner);

        $this->delivery('701', '201')->assertOk();
        $this->delivery('701', '201')->assertOk();
        $this->delivery('702', '202')->assertOk();
        $this->delivery('703', '201', '999')->assertOk();
        $this->assertDatabaseCount('meta_lead_deliveries', 1);
        $this->getJson($settings)->assertOk()->assertJsonPath('data.connections.0.pending_count', 1);
        $this->artisan('meta:import-leads')->assertSuccessful();
        $this->artisan('meta:import-leads')->assertSuccessful();
        $this->assertDatabaseCount('leads', 1);
        $lead = $this->getJson("$path/leads?pipeline_id=$pipeline&source=instagram")->assertOk()->assertJsonPath('data.0.total', 1)
            ->assertJsonPath('data.0.leads.0.name', 'Integration Test')->assertJsonMissingPath('data.0.leads.0.answers')->json('data.0.leads.0.id');
        $this->getJson("$path/leads/$lead")->assertOk()->assertJsonPath('data.answers.course.0', 'Mathematics');
        $this->assertStringNotContainsString('Mathematics', DB::table('leads')->where('id', $lead)->value('answers'));
        $this->deleteJson("$settings/$id")->assertOk()->assertJsonPath('data.connections.0.enabled', false);
        $this->postJson("$settings/$id/retry")->assertConflict();
        $this->delivery('704', '201')->assertOk();
        $this->assertDatabaseCount('meta_lead_deliveries', 1);
    }

    public function test_meta_failure_is_redacted_and_can_be_retried_after_credentials_are_replaced(): void
    {
        $this->configureMeta();
        [$owner, $center, $branch, $path] = $this->fixture();
        $this->login($owner);
        $pipeline = $this->getJson("$path/leads/options")->assertOk()->json('data.pipelines.0.id');
        $connection = MetaLeadConnection::query()->create([
            'center_id' => $center->id, 'pipeline_id' => $pipeline, 'branch_id' => $branch->id,
            'page_id' => '100', 'page_name' => 'Meta Page', 'page_token' => 'safe-token', 'enabled' => true,
        ]);
        $this->delivery('701', '201')->assertOk();
        Http::fakeSequence('https://graph.facebook.com/*/701?*')
            ->push(['error' => ['code' => 190, 'message' => 'secret provider detail']], 400)
            ->push(['id' => '701', 'form_id' => '201', 'platform' => 'fb', 'field_data' => []]);
        $this->artisan('meta:import-leads')->assertSuccessful();
        $settings = "$path/lead-integrations/meta";
        $this->getJson($settings)->assertOk()->assertJsonPath('data.connections.0.last_error', 'Meta token eskirgan yoki bekor qilingan.');
        $this->assertDatabaseCount('leads', 0);
        $this->postJson("$settings/{$connection->id}/retry")->assertOk();
        $this->artisan('meta:import-leads')->assertSuccessful();
        $this->assertDatabaseHas('leads', ['source' => 'facebook', 'meta_lead_id' => '701']);
    }

    private function configureMeta(): void
    {
        config(['services.meta_leads.app_id' => '900', 'services.meta_leads.app_secret' => 'integration-test-key',
            'services.meta_leads.verify_token' => 'verify-key', 'services.meta_leads.version' => 'v26.0']);
    }

    private function delivery(string $id, string $form, string $page = '100')
    {
        $body = json_encode(['object' => 'page', 'entry' => [['id' => $page, 'changes' => [
            ['field' => 'leadgen', 'value' => ['page_id' => $page, 'leadgen_id' => $id, 'form_id' => $form]],
        ]]]], JSON_THROW_ON_ERROR);

        return $this->call('POST', self::HOOK, server: ['CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'integration-test-key')], content: $body);
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $center = $owner->ownedCenters()->create(['name' => 'Lead center']);
        $branch = $center->branches()->create(['name' => 'Branch one', 'address' => 'Test address']);

        return [$owner, $center, $branch, "/api/v1/centers/{$center->id}"];
    }

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('lead-test')->plainTextToken);
    }
}
