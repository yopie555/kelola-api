<?php

namespace Database\Factories;

use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncLog>
 */
class SyncLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'direction' => fake()->randomElement(['pull', 'push']),
            'source' => 'mobile',
            'status' => 'success',
            'records_count' => fake()->numberBetween(1, 20),
            'conflicts_count' => 0,
            'summary' => 'Sinkronisasi data berhasil',
            'error_message' => null,
            'synced_at' => now(),
        ];
    }
}
