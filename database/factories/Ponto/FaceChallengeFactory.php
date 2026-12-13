<?php

namespace Database\Factories\Ponto;

use App\Models\Empresa;
use App\Models\Ponto\FaceChallenge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FaceChallenge>
 */
class FaceChallengeFactory extends Factory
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
            'device_id' => 'device-'.fake()->uuid(),
            'nonce' => Str::uuid()->toString(),
            'action' => fake()->randomElement(FaceChallenge::actions()),
            'expires_at' => now()->addMinutes(5),
            'used_at' => null,
        ];
    }
}
