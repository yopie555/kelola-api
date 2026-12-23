<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Auth\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\SyncLog;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $newUser = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $newUser->assignRole(RoleName::User);

            return $newUser;
        });

        $deviceName = $validated['device_name'] ?? ($request->userAgent() ?: 'api-client');
        $token = $user->createToken($deviceName)->plainTextToken;
        $user->load('roles');

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Registrasi berhasil.', 201);
    }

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
        $lastSyncAt = SyncLog::query()
            ->where('user_id', $user->id)
            ->latest('synced_at')
            ->value('synced_at');

        return ApiResponse::success(
            new UserResource($user),
            'Profil pengguna berhasil diambil.',
            200,
            [
                'meta' => [
                    'active_tokens_count' => $user->tokens()->count(),
                    'device_tokens_count' => $user->deviceTokens()->where('is_active', true)->count(),
                    'last_sync_at' => $lastSyncAt?->toIso8601String(),
                ],
            ],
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

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return ApiResponse::success(
            null,
            'Jika email terdaftar, instruksi pengaturan ulang kata sandi telah dikirim.',
        );
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return ApiResponse::error(__($status), 422);
        }

        return ApiResponse::success(null, 'Kata sandi berhasil diatur ulang.');
    }
}
