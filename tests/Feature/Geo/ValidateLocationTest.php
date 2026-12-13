<?php

namespace Tests\Feature\Geo;

use App\Models\Geo\Terminal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ValidateLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inside_location_is_allowed_without_recording_a_blocked_attempt(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
        ]);

        $user->terminals()->attach($terminal);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'accuracy_meters' => 10,
            'is_mock_location' => false,
        ])
            ->assertOk()
            ->assertJson([
                'allowed' => true,
                'reason' => null,
            ]);

        $this->assertDatabaseCount('blocked_location_attempts', 0);
    }

    public function test_outside_location_is_blocked_and_attempt_is_recorded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
        ]);

        $user->terminals()->attach($terminal);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5605,
            'longitude' => -46.6333,
            'accuracy_meters' => 10,
            'is_mock_location' => false,
        ])
            ->assertOk()
            ->assertJson([
                'allowed' => false,
                'reason' => 'outside_area',
            ]);

        $this->assertDatabaseHas('blocked_location_attempts', [
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'reason' => 'outside_area',
        ]);
    }

    public function test_mock_location_is_blocked_before_camera_is_available(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
        ]);

        $user->terminals()->attach($terminal);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'accuracy_meters' => 10,
            'is_mock_location' => true,
        ])
            ->assertOk()
            ->assertJson([
                'allowed' => false,
                'reason' => 'mock_location',
            ]);

        $this->assertDatabaseHas('blocked_location_attempts', [
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'reason' => 'mock_location',
        ]);
    }

    public function test_low_accuracy_location_is_blocked(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
        ]);

        $user->terminals()->attach($terminal);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'accuracy_meters' => 25,
            'is_mock_location' => false,
        ])
            ->assertOk()
            ->assertJson([
                'allowed' => false,
                'reason' => 'low_accuracy',
            ]);

        $this->assertDatabaseHas('blocked_location_attempts', [
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'reason' => 'low_accuracy',
        ]);
    }

    public function test_inactive_terminal_is_blocked(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
            'active' => false,
        ]);

        $user->terminals()->attach($terminal);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'accuracy_meters' => 10,
            'is_mock_location' => false,
        ])
            ->assertOk()
            ->assertJson([
                'allowed' => false,
                'reason' => 'terminal_inactive',
            ]);

        $this->assertDatabaseHas('blocked_location_attempts', [
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'reason' => 'terminal_inactive',
        ]);
    }

    public function test_terminal_not_assigned_to_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $terminal = Terminal::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'radius_meters' => 100,
            'maximum_accuracy_meters' => 20,
        ]);

        $this->postJson('/api/location/validate', [
            'terminal_id' => $terminal->id,
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'accuracy_meters' => 10,
            'is_mock_location' => false,
        ])->assertForbidden();

        $this->assertDatabaseCount('blocked_location_attempts', 0);
    }
}
