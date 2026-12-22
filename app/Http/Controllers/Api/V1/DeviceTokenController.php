<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Notification\StoreDeviceTokenRequest;
use App\Http\Resources\DeviceTokenResource;
use App\Models\DeviceToken;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class DeviceTokenController extends Controller
{
    public function store(StoreDeviceTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $tokenHash = hash('sha256', $validated['token']);

        $deviceToken = DeviceToken::updateOrCreate(
            ['token_hash' => $tokenHash],
            [
                'user_id' => $request->user()->id,
                'token' => $validated['token'],
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
                'is_active' => true,
                'last_used_at' => now(),
            ],
        );

        return ApiResponse::success(
            new DeviceTokenResource($deviceToken),
            'Token perangkat berhasil didaftarkan.',
            $deviceToken->wasRecentlyCreated ? 201 : 200,
        );
    }

    public function destroy(DeviceToken $deviceToken): JsonResponse
    {
        Gate::authorize('delete', $deviceToken);

        $deviceToken->delete();

        return ApiResponse::success(null, 'Token perangkat berhasil dihapus.');
    }
}
