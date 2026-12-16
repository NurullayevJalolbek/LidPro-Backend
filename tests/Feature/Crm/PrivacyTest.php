<?php

namespace Tests\Feature\Crm;

use App\Enums\RoleType;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_guest_documents_and_crawlers(): void
    {
        foreach (['privacy-policy', 'data-deletion'] as $document) {
            foreach (['uz', 'ru', 'en'] as $lang) {
                $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->get("https://lidpro-crm.duckdns.org/$document?lang=$lang")
                    ->assertOk()->assertSee('<html lang="'.$lang.'">', false)->assertSee('name="description"', false);
                $this->withHeader('User-Agent', 'Instagram')->get("/api/v1/public/$document?lang=$lang")->assertOk();
            }
            $this->get("/$document/missing")->assertNotFound();
        }
    }

    public function test_permissions_validation_preview_and_publication(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $center = EducationCenter::create(['owner_user_id' => $owner->id, 'name' => 'Private name', 'is_active' => true]);
        $center->members()->attach($member->id, ['is_active' => true]);
        $url = "/api/v1/centers/$center->id/privacy-policy";
        $this->getJson($url)->assertUnauthorized();
        $this->putJson($url)->assertUnauthorized();
        $this->login($member);
        $this->getJson($url)->assertForbidden();
        $this->putJson($url)->assertForbidden();
        $this->postJson("$url/preview/privacy-policy")->assertForbidden();
        $this->login($owner);
        $this->getJson('/api/v1/privacy-policy')->assertForbidden();
        $this->getJson('/api/v1/centers/999999/privacy-policy')->assertNotFound();
        $data = $this->getJson($url)->assertOk()->assertJsonStructure(['data' => ['slug', 'organization', 'email', 'phone', 'texts' => ['uz', 'ru', 'en']]])->json('data');
        $this->putJson($url, ['slug' => '../', 'email' => 'bad'])->assertUnprocessable()->assertJsonValidationErrors(['slug', 'organization', 'email', 'texts.en.policy']);
        $data['slug'] = 'devora-academy';
        $data['organization'] = 'Public & Co';
        $data['email'] = 'office@example.org';
        $data['texts']['uz']['policy'] = '<img src=x onerror=alert(1)>Sinov';
        $this->postJson("$url/preview/privacy-policy", $data)->assertOk()->assertSee('Sinov');
        $this->get('/privacy-policy/devora-academy')->assertNotFound();
        $this->putJson($url, $data)->assertCreated()->assertJsonPath('data.texts.uz.policy', 'Sinov');
        $this->putJson($url, [...$data, 'slug' => 'renamed'])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->putJson($url, [...$data, 'email' => null, 'phone' => null])->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
        $data['texts']['ru']['deletion'] = 'Инструкция центра';
        $this->putJson($url, [...$data, 'center_id' => 9999])->assertOk();
        Auth::forgetGuards();
        $this->withoutToken();
        $this->get('/api/v1/public/data-deletion/devora-academy?lang=ru')->assertOk()->assertSee('Инструкция центра');
        $this->get('/data-deletion/devora-academy?lang=en')->assertOk()->assertDontSee('Инструкция центра');
        foreach (['privacy-policy', 'data-deletion'] as $document) {
            $this->get("/$document/devora-academy")->assertOk()->assertSee('Public & Co')->assertSee('office@example.org')
                ->assertDontSee('Private name')->assertDontSee('onerror')->assertDontSee('center_id');
            $this->get("/$document")->assertDontSee('office@example.org');
        }
        $other = EducationCenter::create(['owner_user_id' => $member->id, 'name' => 'Other', 'is_active' => true]);
        $this->login($member);
        $this->putJson($url, $data)->assertForbidden();
        $this->putJson("/api/v1/centers/$other->id/privacy-policy", $data)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $center->update(['is_active' => false]);
        $this->get('/privacy-policy/devora-academy')->assertNotFound();
    }

    public function test_global_edit(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role_slug' => RoleType::SuperAdmin])->save();
        $this->login($admin);
        $url = '/api/v1/privacy-policy';
        $data = $this->getJson($url)->assertOk()->json('data');
        $data['phone'] = '+998901234567';
        $this->putJson($url, $data)->assertCreated();
        $this->get('/data-deletion?lang=en')->assertSee($data['phone']);
    }
}
