<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = Str::uuid()->toString().'.jpg';

        return [
            'user_id' => User::factory(),
            'mediable_type' => null,
            'mediable_id' => null,
            'disk' => 'public',
            'path' => 'media/'.$fileName,
            'original_name' => 'sample-image.jpg',
            'file_name' => $fileName,
            'mime_type' => 'image/jpeg',
            'size' => fake()->numberBetween(1024, 512000),
            'collection' => 'default',
        ];
    }
}
