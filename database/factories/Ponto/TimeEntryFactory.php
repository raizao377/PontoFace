<?php

namespace Database\Factories\Ponto;

use App\Models\Empresa;
use App\Models\Geo\Terminal;
use App\Models\Ponto\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'user_id' => User::factory(),
            'terminal_id' => Terminal::factory(),
            'device_id' => 'device-'.fake()->uuid(),
            'recorded_at' => now(),
            'match_score' => fake()->randomFloat(4, 0, 1),
        ];
    }
}
