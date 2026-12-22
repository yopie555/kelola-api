<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['item.created', 'item.updated', 'media.uploaded', 'sync.pull']),
            'description' => fake()->sentence(6),
            'subject_type' => null,
            'subject_id' => null,
            'source' => fake()->randomElement(['web', 'mobile', 'system']),
            'status' => 'success',
            'metadata' => null,
        ];
    }
}
