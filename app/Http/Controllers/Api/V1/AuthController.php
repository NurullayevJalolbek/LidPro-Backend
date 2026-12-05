<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function __construct(private AuthContract $auth) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->auth->login($request->validated());

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at->toIso8601String(),
                'user' => new UserResource($token->accessToken->tokenable),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        abort_unless($token instanceof PersonalAccessToken, 401);

        $this->auth->logout($token);

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->currentAccessToken() instanceof PersonalAccessToken, 401);

        return UserResource::make($request->user())->response()->header('Cache-Control', 'no-store');
    }
}
