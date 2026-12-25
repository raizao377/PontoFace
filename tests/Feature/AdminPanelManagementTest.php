<?php

namespace Tests\Feature;

use App\Filament\Resources\Geo\Terminals\Pages\CreateTerminal;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Empresa;
use App\Models\Geo\Terminal;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelManagementTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->empresa = Empresa::factory()->create();
        $this->actingAs(User::factory()->admin()->create(['empresa_id' => $this->empresa->id]));
    }

    public function test_terminal_can_be_created(): void
    {
        Livewire::test(CreateTerminal::class)
            ->fillForm([
                'empresa_id' => $this->empresa->id,
                'name' => 'Matriz',
                'latitude' => -23.5505,
                'longitude' => -46.6333,
                'radius_meters' => 100,
                'maximum_accuracy_meters' => 20,
                'active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('terminals', [
            'name' => 'Matriz',
            'radius_meters' => 100,
            'active' => true,
            'empresa_id' => $this->empresa->id,
        ]);
    }

    public function test_collaborator_can_be_created_and_linked_to_terminals(): void
    {
        $terminal = Terminal::factory()->create(['empresa_id' => $this->empresa->id]);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'empresa_id' => $this->empresa->id,
                'name' => 'Colaborador Teste',
                'email' => 'colaborador@pontogeo.test',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'terminals' => [$terminal->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()
            ->where('email', 'colaborador@pontogeo.test')
            ->firstOrFail();

        $this->assertSame($this->empresa->id, $user->empresa_id);
        $this->assertTrue(
            $user->terminals()->whereKey($terminal->id)->exists(),
        );
    }
}
