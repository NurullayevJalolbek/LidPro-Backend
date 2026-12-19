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

    public function test_pipeline_layout_and_inbox_assignment_are_scoped_and_atomic(): void
    {
        [$owner, $center, $branch, $path] = $this->fixture();
        $url = "$path/leads";
        $this->postJson("$url/assign")->assertUnauthorized();
        $this->login($owner);
        $id = $this->getJson("$url/options")->json('data.pipelines.0.id');
        $stage = 's_1234567890abcdef';
        $layout = ['order' => ['inbox', $stage, 'won', 'contact', 'follow_up', 'lost'], 'colors' => [$stage => '#AA4400'], 'accept' => $stage];
        $data = ['name' => 'Doska', 'stage_labels' => [$stage => 'Sinov'], 'layout' => $layout];
        $this->putJson("$url/pipelines/$id", $data)->assertOk()->assertJsonPath('data.layout.order.1', $stage);
        $this->getJson("$url/options")->assertJsonPath("data.pipelines.0.layout.colors.$stage", '#AA4400');
        $this->putJson("$url/pipelines/$id", [...$data, 'layout' => [...$layout, 'order' => ['inbox', 'contact']]])->assertUnprocessable();
        $other = $this->postJson("$url/pipelines", ['name' => 'Other'])->json('data.id');
        $record = ['pipeline_id' => $id, 'branch_id' => $branch->id, 'stage' => 'inbox', 'name' => 'Test'];
        $this->postJson($url, [...$record, 'pipeline_id' => $other, 'stage' => $stage])->assertUnprocessable()->assertJsonValidationErrors('stage');
        $ids = [];
        foreach (range(1, 3) as $i) {
            $ids[] = $this->postJson($url, $record)->assertCreated()->json('data.id');
        }
        $this->postJson("$url/$ids[2]/accept")->assertOk()->assertJsonPath('data.stage', $stage);
        $payload = ['pipeline_id' => $id, 'ids' => $ids, 'assignee_id' => $owner->id];
        $this->postJson("$url/assign", [])->assertUnprocessable()->assertJsonValidationErrors(['ids', 'assignee_id']);
        $this->postJson("$url/assign", $payload)->assertConflict();
        $this->postJson("$url/assign", [...$payload, 'ids' => array_slice($ids, 0, 2)])->assertOk()->assertJsonPath('data.assigned', 2);
        $this->getJson("$url?pipeline_id=$id")->assertJsonPath('data.1.stage', $stage)->assertJsonPath('data.1.total', 3);
        $this->patchJson("$url/$ids[0]/stage", ['stage' => 'won'])->assertOk();
        $this->getJson("$url?pipeline_id=$id&only_stages[]=$stage&only_stages[]=won")->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.total', 2)->assertJsonPath('data.1.total', 1);
        $this->getJson("$url?pipeline_id=$id&only_stages[]=missing")->assertUnprocessable();
        $this->patchJson("$url/$ids[0]/stage", ['stage' => $stage])->assertOk();
        $this->getJson("$url?pipeline_id=$id&view=list&stage=$stage")->assertJsonPath('meta.total', 3);
        foreach (range(1, 9) as $i) {
            $this->postJson($url, $record)->assertCreated();
        }
        $this->getJson("$url?pipeline_id=$id&column_pages[inbox]=2")->assertOk()
            ->assertJsonPath('data.0.page', 2)->assertJsonCount(1, 'data.0.leads')->assertJsonCount(3, 'data.1.leads');
    }

    public function test_workflow_limits_results_and_mutations_to_the_correct_work_space_and_branch(): void
    {
        [$owner, $center, $branch, $path] = $this->fixture();
        $second = $center->branches()->create(['name' => 'Second', 'address' => 'Address']);
        $this->getJson("$path/leads/options")->assertUnauthorized();
        $this->login($owner);
        $pipeline = $this->getJson("$path/leads/options")->assertOk()->assertJsonCount(5, 'data.stages')->json('data.pipelines.0.id');
        $this->postJson("$path/leads/pipelines", ['name' => 'Summer', 'stage_labels' => ['inbox' => 'Incoming']])
            ->assertCreated()->assertJsonPath('data.stage_labels.inbox', 'Yangi lidlar');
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
        $this->getJson("$path/leads/options")->assertOk()->assertJsonPath('data.pipelines.0.can_view_inbox', false);
        $this->getJson("$path/leads?pipeline_id=$pipeline")->assertOk()->assertJsonPath('data.0.stage', 'inbox')
            ->assertJsonPath('data.0.total', 0)->assertJsonCount(0, 'data.0.leads');
        $this->getJson("$path/leads?pipeline_id=$pipeline&view=list&search=Aziza")->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("$path/leads/$id")->assertNotFound();
        $this->postJson("$path/leads/$id/accept")->assertNotFound();
        $this->patchJson("$path/leads/$id/stage", ['stage' => 'won'])->assertNotFound();
        $this->postJson("$path/leads/$id/archive")->assertNotFound();
        $this->putJson("$path/leads/$id", $record)->assertNotFound();
        $this->postJson("$path/leads", $record)->assertForbidden();
        $this->postJson("$path/leads/assign", ['pipeline_id' => $pipeline, 'ids' => [$id], 'assignee_id' => $member->id])->assertNotFound();
        $access = ['name' => 'LidPro', 'inbox_user_ids' => [$member->id]];
        $url = "$path/leads/pipelines/$pipeline";
        $this->putJson($url, $access)->assertForbidden();
        $this->login($owner);
        $this->putJson($url, [...$access, 'inbox_user_ids' => [User::factory()->create()->id]])->assertUnprocessable();
        $this->putJson($url, $access)->assertOk();
        $this->putJson($url, ['name' => 'LidPro'])->assertOk();
        $this->getJson("$path/leads/options")->assertJsonPath('data.pipelines.0.inbox_user_ids', [$member->id]);
        $this->login($member);
        $this->getJson("$path/leads/options")->assertJsonPath('data.pipelines.0.can_view_inbox', true)
            ->assertJsonPath('data.pipelines.1.can_view_inbox', false)->assertJsonPath('data.pipelines.0.inbox_user_ids', null);
        $this->getJson("$path/leads?pipeline_id=$pipeline&view=list")->assertOk()->assertJsonPath('meta.total', 1);
        $this->putJson("$path/leads/pipelines/$pipeline", ['name' => 'Restricted'])->assertForbidden();
        $this->postJson("$path/leads/assign", ['pipeline_id' => $pipeline, 'ids' => [$hidden], 'assignee_id' => $member->id])->assertNotFound();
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

        $this->login($owner);
        $this->putJson($url, [...$access, 'inbox_user_ids' => []])->assertOk();
        $this->login($member);
        $this->patchJson("$path/leads/$id/stage", ['stage' => 'inbox'])->assertForbidden();
        $this->getJson("$path/leads/$id")->assertOk();
        [, , , $foreign] = $this->fixture();
        $this->getJson("$foreign/leads/options")->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['ig', 'instagram'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['fb', 'facebook'])]
    public function test_meta_connections_verify_tokens_and_import_signed_deliveries_once(string $platform, string $source): void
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
                'id' => '701', 'form_id' => '201', 'platform' => $platform, 'created_time' => '2026-12-08T00:00:00+0000',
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
        $lead = $this->getJson("$path/leads?pipeline_id=$pipeline&source=$source")->assertOk()->assertJsonPath('data.0.total', 1)
            ->assertJsonPath('data.0.stage', 'inbox')->assertJsonPath('data.0.leads.0.name', 'Integration Test')->assertJsonMissingPath('data.0.leads.0.answers')->json('data.0.leads.0.id');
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
