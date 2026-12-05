<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService implements AuthContract
{
    public function login(#[\SensitiveParameter] array $credentials): NewAccessToken
    {
        $guard = Auth::guard('web');

        if (! $guard->once(['login' => $credentials['username'], 'password' => $credentials['password'], 'is_active' => true])) {
            throw ValidationException::withMessages([
                'username' => 'Login yoki parol noto‘g‘ri.',
            ]);
        }

        /** @var User $user */
        $user = $guard->user();

        $role = $user->role_slug;

        return $user->createToken('lidpro-crm', $role === null ? [] : [$role->value], expiresAt: now()->addWeek());
    }

    public function logout(PersonalAccessToken $token): void
    {
        $token->delete();
    }
}
