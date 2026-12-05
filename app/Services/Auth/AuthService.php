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

        if (! $guard->once($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Email manzili yoki parol noto‘g‘ri.',
            ]);
        }

        /** @var User $user */
        $user = $guard->user();

        return $user->createToken('lidpro-crm', expiresAt: now()->addWeek());
    }

    public function logout(PersonalAccessToken $token): void
    {
        $token->delete();
    }
}
