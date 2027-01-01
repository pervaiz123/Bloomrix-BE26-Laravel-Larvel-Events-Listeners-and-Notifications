<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiLoginRequest;
use App\Http\Resources\Api\V1\AuthenticatedUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class ApiAuthenticationController extends Controller
{
    private const ADMIN_ABILITIES = [
        'employees:read:any',
        'employees:create',
        'employees:update:any',
        'employees:delete',
        'departments:read',
    ];

    private const EMPLOYEE_ABILITIES = [
        'employees:read:self',
        'employees:update:self',
        'departments:read',
    ];

    public function login(ApiLoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('email', $credentials['email'])->first();

        if (
            ! $user
            || ! Hash::check($credentials['password'], $user->password)
            || ! $user->is_active
            || (! $user->isAdmin() && ! $user->isEmployee())
        ) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials are incorrect.',
                'errors' => [],
            ], 401);
        }

        $abilities = $user->isAdmin()
            ? self::ADMIN_ABILITIES
            : self::EMPLOYEE_ABILITIES;

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 720));
        $accessToken = $user->createToken(
            $credentials['device_name'] ?? 'api-token',
            $abilities,
            $expiresAt
        );

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'token' => $accessToken->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $accessToken->accessToken->expires_at?->toISOString(),
                'user' => (new AuthenticatedUserResource($user))->resolve($request),
                'abilities' => $abilities,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Authenticated user retrieved successfully.',
            'data' => (new AuthenticatedUserResource($request->user()))->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()->currentAccessToken();

        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }

        Auth::forgetGuards();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully. The current access token has been revoked.',
            'data' => null,
        ]);
    }
}
