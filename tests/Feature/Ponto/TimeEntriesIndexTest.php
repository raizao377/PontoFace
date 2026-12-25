<?php

namespace Tests\Feature\Ponto;

use App\Domain\Empresa\CurrentEmpresa;
use App\Models\Empresa;
use App\Models\Geo\Terminal;
use App\Models\Ponto\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TimeEntriesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_authenticated_users_time_entries_within_empresa(): void
    {
        $empresa = Empresa::factory()->create();
        $otherEmpresa = Empresa::factory()->create();

        $user = User::factory()->create(['empresa_id' => $empresa->id]);
        $otherUser = User::factory()->create(['empresa_id' => $empresa->id]);
        $terminal = Terminal::factory()->create(['empresa_id' => $empresa->id, 'name' => 'Matriz']);

        app(CurrentEmpresa::class)->set($empresa);
        TimeEntry::query()->create([
            'empresa_id' => $empresa->id,
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'device_id' => 'device-1',
            'recorded_at' => now()->subMinute(),
            'match_score' => 0.91,
        ]);
        TimeEntry::query()->create([
            'empresa_id' => $empresa->id,
            'user_id' => $otherUser->id,
            'terminal_id' => $terminal->id,
            'device_id' => 'device-2',
            'recorded_at' => now(),
            'match_score' => 0.88,
        ]);

        app(CurrentEmpresa::class)->set($otherEmpresa);
        $foreignTerminal = Terminal::factory()->create(['empresa_id' => $otherEmpresa->id]);
        $foreignUser = User::factory()->create(['empresa_id' => $otherEmpresa->id]);
        TimeEntry::query()->create([
            'empresa_id' => $otherEmpresa->id,
            'user_id' => $foreignUser->id,
            'terminal_id' => $foreignTerminal->id,
            'device_id' => 'device-x',
            'recorded_at' => now(),
            'match_score' => 0.77,
        ]);
        app(CurrentEmpresa::class)->clear();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/time-entries');

        $response->assertOk()
            ->assertJsonCount(1, 'time_entries')
            ->assertJsonPath('time_entries.0.terminal_name', 'Matriz')
            ->assertJsonPath('time_entries.0.match_score', 0.91);
    }
}
