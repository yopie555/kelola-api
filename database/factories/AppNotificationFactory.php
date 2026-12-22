<?php

namespace Database\Factories;

use App\Enums\FcmStatus;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AppNotification>
 */
class AppNotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => Str::uuid()->toString(),
            'user_id' => User::factory(),
            'sender_id' => null,
            'target_label' => 'Pengguna',
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(10),
            'data' => ['screen' => 'notifications'],
            'fcm_status' => FcmStatus::Sent,
            'sent_count' => 1,
            'failed_count' => 0,
            'read_at' => null,
            'sent_at' => now(),
        ];
    }
}
