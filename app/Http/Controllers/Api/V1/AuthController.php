<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return ApiResponse::error('Email atau password tidak valid.', 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error('Akun Anda dinonaktifkan. Silakan hubungi administrator.', 403);
        }

        $deviceName = $credentials['device_name'] ?? ($request->userAgent() ?: 'api-client');
        $token = $user->createToken($deviceName)->plainTextToken;
        $user->load('roles');

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Login berhasil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->boolean('all_devices')) {
            $user->tokens()->delete();
        } else {
            $user->currentAccessToken()?->delete();
        }

        return ApiResponse::success(null, 'Logout berhasil.');
    }

    public function revokeTokens(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        if ($request->boolean('except_current') && $currentTokenId !== null) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        } else {
            $user->tokens()->delete();
        }

        return ApiResponse::success(null, 'Token aktif berhasil dicabut.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles');

        return ApiResponse::success(
            new UserResource($user),
            'Profil pengguna berhasil diambil.',
            200,
            ['meta' => ['active_tokens_count' => $user->tokens()->count()]],
        );
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->safe()->only(['name', 'email', 'phone']));
        $user->load('roles');

        return ApiResponse::success(new UserResource($user), 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update([
            'password' => $request->validated('password'),
        ]);

        if ($request->boolean('revoke_other_tokens', true)) {
            $currentTokenId = $user->currentAccessToken()?->id;
            $query = $user->tokens();
            if ($currentTokenId !== null) {
                $query->where('id', '!=', $currentTokenId);
            }
            $query->delete();
        }

        return ApiResponse::success(null, 'Password berhasil diperbarui.');
    }
}
