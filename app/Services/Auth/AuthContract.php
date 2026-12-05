<?php

namespace App\Services\Auth;

use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

interface AuthContract
{
    /** @param array{username: string, password: string} $credentials */
    public function login(#[\SensitiveParameter] array $credentials): NewAccessToken;

    public function logout(PersonalAccessToken $token): void;
}
