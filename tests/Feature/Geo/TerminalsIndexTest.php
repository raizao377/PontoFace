<?php

namespace Tests\Feature\Geo;

use App\Models\Geo\Terminal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TerminalsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/terminals')->assertUnauthorized();
    }

    public function test_unauthenticated_request_without_json_header_returns_unauthorized(): void
    {
        $this->get('/api/terminals')->assertUnauthorized();
    }

    public function test_returns_only_active_terminals_linked_to_the_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $allowed = Terminal::factory()->create([
            'name' => 'Matriz',
            'active' => true,
        ]);
        $inactive = Terminal::factory()->create([
            'name' => 'Inativa',
            'active' => false,
        ]);
        $foreign = Terminal::factory()->create([
            'name' => 'Outra unidade',
            'active' => true,
        ]);

        $user->terminals()->attach([$allowed->id, $inactive->id]);
        $otherUser->terminals()->attach($foreign->id);

        $this->getJson('/api/terminals')
            ->assertOk()
            ->assertJsonCount(1, 'terminals')
            ->assertJsonPath('terminals.0.name', 'Matriz')
            ->assertJsonMissing(['name' => 'Inativa'])
            ->assertJsonMissing(['name' => 'Outra unidade']);
    }

    public function test_returns_empty_list_when_user_has_no_terminals(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/terminals')
            ->assertOk()
            ->assertJsonCount(0, 'terminals');
    }
}
