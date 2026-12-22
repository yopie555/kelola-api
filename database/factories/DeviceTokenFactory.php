<?php

namespace Database\Factories;

use App\Enums\DevicePlatform;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceToken>
 */
class DeviceTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = 'fcm_'.Str::random(64);

        return [
            'user_id' => User::factory(),
            'token' => $token,
            'token_hash' => hash('sha256', $token),
            'platform' => DevicePlatform::Android,
            'device_name' => 'Expo Android Device',
            'app_version' => '1.0.0',
            'is_active' => true,
            'last_used_at' => now(),
        ];
    }
}
