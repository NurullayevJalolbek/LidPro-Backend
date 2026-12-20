<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_credentials_issue_a_bearer_token_and_return_the_user(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();

        $profile = [
            ...$user->only('id', 'name', 'username', 'email'),
            'role' => null,
            'panel' => 'crm',
            'client_id' => null,
        ];

        $response = $this->postJson(route('api.v1.auth.login'), [
            'username' => ' '.strtoupper($user->username).' ',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_at', now()->addWeek()->toIso8601String())
            ->assertJsonPath('data.user', $profile);

        $token = $response->json('data.token');
        $storedToken = $user->tokens()->sole();
        $this->assertNotSame($token, $storedToken->token);

        Auth::forgetGuards();
        $this->getJson(route('api.v1.auth.me'), ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertExactJson(['data' => $profile]);
    }

    public function test_invalid_credentials_return_422_without_issuing_a_token(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'username' => $user->username,
            'password' => 'incorrect',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'Login yoki parol noto‘g‘ri.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_username_and_missing_password_return_field_errors(): void
    {
        $this->postJson(route('api.v1.auth.login'), ['username' => 'invalid@email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_an_email_without_a_username_cannot_sign_in(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        $this->getJson(route('api.v1.auth.me'))->assertUnauthorized();
        $this->postJson(route('api.v1.auth.logout'))->assertUnauthorized();
    }

    public function test_an_expired_token_cannot_access_the_profile(): void
    {
        $this->freezeTime();
        $token = User::factory()->create()->createToken('expired', expiresAt: now()->subMinute());

        $this->getJson(route('api.v1.auth.me'), ['Authorization' => 'Bearer '.$token->plainTextToken])
            ->assertUnauthorized();
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('current');
        $other = $user->createToken('other');

        $this->postJson(route('api.v1.auth.logout'), [], ['Authorization' => 'Bearer '.$current->plainTextToken])
            ->assertNoContent();

        Auth::forgetGuards();
        $this->getJson(route('api.v1.auth.me'), ['Authorization' => 'Bearer '.$current->plainTextToken])
            ->assertUnauthorized();

        Auth::forgetGuards();
        $this->getJson(route('api.v1.auth.me'), ['Authorization' => 'Bearer '.$other->plainTextToken])
            ->assertOk();
    }

    public function test_repeated_login_attempts_are_throttled(): void
    {
        $this->freezeTime();
        $credentials = ['username' => 'another-user', 'password' => 'incorrect'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('api.v1.auth.login'), $credentials)->assertUnprocessable();
        }

        $this->postJson(route('api.v1.auth.login'), $credentials)->assertTooManyRequests();
    }
}
