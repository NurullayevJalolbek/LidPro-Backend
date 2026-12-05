<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_page_renders_the_lidpro_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('LidPro CRM')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false);
    }

    public function test_valid_credentials_start_a_session(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirectToRoute('home');

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertOk()->assertSee('Tizimga muvaffaqiyatli kirdingiz');
    }

    public function test_invalid_credentials_keep_the_username_and_leave_the_user_signed_out(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'incorrect password',
        ])->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['username' => 'Login yoki parol noto‘g‘ri.'])
            ->assertSessionHasInput('username', $user->username)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
    }

    public function test_empty_credentials_show_uzbek_validation_messages(): void
    {
        $this->from(route('login'))->post(route('login.store'), [])
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors([
                'username' => 'Loginni kiriting.',
                'password' => 'Parolingizni kiriting.',
            ]);
    }

    public function test_login_attempts_are_limited_for_the_same_username(): void
    {
        $this->freezeTime();

        $credentials = ['username' => 'another-user', 'password' => 'incorrect password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $credentials)->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_signed_in_users_can_end_their_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirectToRoute('login');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login_if_they_submit_logout(): void
    {
        $this->post(route('logout'))->assertRedirectToRoute('login');
    }
}
