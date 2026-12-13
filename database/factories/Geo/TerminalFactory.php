<?php

namespace Database\Factories\Geo;

use App\Models\Geo\Terminal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Terminal>
 */
class TerminalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'latitude' => fake()->latitude(-90, 90),
            'longitude' => fake()->longitude(-180, 180),
            'radius_meters' => fake()->numberBetween(5, 100),
            'maximum_accuracy_meters' => fake()->numberBetween(10, 50),
            'active' => true,
        ];
    }
}
