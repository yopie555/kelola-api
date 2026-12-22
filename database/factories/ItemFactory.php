<?php

namespace Database\Factories;

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'code' => strtoupper(fake()->unique()->bothify('ITM-####-??')),
            'name' => ucwords(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'status' => ItemStatus::Active,
            'quantity' => fake()->numberBetween(1, 100),
            'min_stock' => 5,
            'unit' => fake()->randomElement(['pcs', 'unit', 'box', 'paket']),
            'price' => fake()->randomFloat(2, 10000, 2500000),
            'metadata' => [
                'location' => fake()->randomElement(['Gudang A', 'Gudang B', 'Kantor Pusat']),
            ],
        ];
    }
}
