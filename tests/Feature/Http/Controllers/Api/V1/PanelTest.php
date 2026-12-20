<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\RoleType;
use App\Models\EducationCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function signIn(User $user, string $panel): void
    {
        $result = $this->postJson('/api/v1/auth/login', [
            'username' => $user->login, 'password' => 'password',
            'panel' => $panel === 'crm' ? 'admin' : 'crm',
        ])->assertOk()->assertJsonPath('data.user.panel', $panel);

        Auth::forgetGuards();
        $this->withToken($result->json('data.token'));
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.panel', $panel);
    }

    public function test_owner_dashboard_directory_and_boundaries(): void
    {
        $admin = User::factory()->create(['role_slug' => RoleType::SuperAdmin]);
        $owner = User::factory()->create();
        $center = EducationCenter::create(['owner_user_id' => $owner->id, 'name' => 'Ilm']);
        $center->branches()->create(['name' => 'Asosiy', 'address' => 'Toshkent', 'phone' => '+998900000000']);
        $this->signIn($admin, 'admin');
        $this->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('data.centers', 1)
            ->assertJsonPath('data.branches', 1)->assertJsonPath('data.students', 0);
        $this->getJson('/api/v1/admin/centers?q=Ilm')->assertOk()->assertJsonPath('data.0.owner', $owner->name)
            ->assertJsonPath('total', 1)->assertJsonMissingPath('data.0.password');
        $this->getJson('/api/v1/admin/centers?q=nomatch987')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/centers?page=0&q[]=bad')->assertUnprocessable()->assertJsonValidationErrors(['page', 'q']);
        $this->getJson('/api/v1/admin/centers/'.$center->id)->assertOk()->assertJsonPath('data.branches.0.name', 'Asosiy');
        $this->getJson('/api/v1/admin/centers/999')->assertNotFound();
        $this->getJson('/api/v1/centers')->assertForbidden();
        $this->getJson('/api/v1/centers/'.$center->id)->assertForbidden();
        $this->getJson('/api/v1/privacy-policy')->assertOk();
    }

    public function test_crm_owner_and_employee_cannot_select_platform(): void
    {
        foreach ([RoleType::Admin, null] as $role) {
            Auth::forgetGuards();
            $this->signIn(User::factory()->create(['role_slug' => $role]), 'crm');
            $this->getJson('/api/v1/centers')->assertOk();
            foreach (['admin/overview', 'admin/centers', 'admin/centers/1', 'privacy-policy'] as $path) {
                $this->getJson('/api/v1/'.$path)->assertForbidden();
            }
        }
    }

    public function test_guest_and_inactive_super_admin_are_denied(): void
    {
        foreach (['overview', 'centers', 'centers/1'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)->assertUnauthorized();
        }
        $user = User::factory()->create(['role_slug' => RoleType::SuperAdmin, 'is_active' => false]);
        $this->withToken($user->createToken('disabled')->plainTextToken)->getJson('/api/v1/admin/overview')->assertForbidden();
    }

    public function test_login_throttle_on_shared_endpoint(): void
    {
        $this->freezeTime();
        $credentials = ['username' => 'missing-user', 'password' => 'wrong'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', $credentials)->assertUnprocessable()->assertJsonValidationErrors('username');
        }
        $this->postJson('/api/v1/auth/login', $credentials)->assertTooManyRequests();
    }

    public function test_old_entry_points_only_redirect_to_the_shared_login(): void
    {
        foreach (['/', '/login', '/admin'] as $path) {
            $this->get($path)->assertRedirect(rtrim(config('lidpro.frontend_url'), '/').'/login');
        }
        $this->post('/login')->assertMethodNotAllowed();
        $this->post('/logout')->assertNotFound();
    }
}
