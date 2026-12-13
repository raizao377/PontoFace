<?php

namespace Tests\Feature\Empresa;

use App\Domain\Empresa\CurrentEmpresa;
use App\Models\Empresa;
use App\Models\Ponto\FaceChallenge;
use App\Models\Ponto\TimeEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_time_entries_are_isolated_by_empresa(): void
    {
        [$empresaA, $empresaB] = Empresa::factory()->count(2)->create()->all();

        $entryA = TimeEntry::factory()->create(['empresa_id' => $empresaA->id]);
        $entryB = TimeEntry::factory()->create(['empresa_id' => $empresaB->id]);

        $current = app(CurrentEmpresa::class);

        $current->set($empresaA);
        $this->assertEqualsCanonicalizing([$entryA->id], TimeEntry::query()->pluck('id')->all());

        $current->set($empresaB);
        $this->assertEqualsCanonicalizing([$entryB->id], TimeEntry::query()->pluck('id')->all());

        $current->clear();
        $this->assertEqualsCanonicalizing(
            [$entryA->id, $entryB->id],
            TimeEntry::query()->pluck('id')->all(),
        );
    }

    public function test_face_challenges_are_isolated_by_empresa(): void
    {
        [$empresaA, $empresaB] = Empresa::factory()->count(2)->create()->all();

        $challengeA = FaceChallenge::factory()->create(['empresa_id' => $empresaA->id]);
        $challengeB = FaceChallenge::factory()->create(['empresa_id' => $empresaB->id]);

        $current = app(CurrentEmpresa::class);

        $current->set($empresaA);
        $this->assertEqualsCanonicalizing([$challengeA->id], FaceChallenge::query()->pluck('id')->all());

        $current->set($empresaB);
        $this->assertEqualsCanonicalizing([$challengeB->id], FaceChallenge::query()->pluck('id')->all());

        $current->clear();
        $this->assertEqualsCanonicalizing(
            [$challengeA->id, $challengeB->id],
            FaceChallenge::query()->pluck('id')->all(),
        );
    }

    public function test_new_records_inherit_the_current_empresa(): void
    {
        $empresa = Empresa::factory()->create();

        app(CurrentEmpresa::class)->set($empresa);

        $entry = TimeEntry::factory()->create(['empresa_id' => null]);
        $challenge = FaceChallenge::factory()->make(['empresa_id' => null]);
        $challenge->save();

        $this->assertSame($empresa->id, $entry->empresa_id);
        $this->assertSame($empresa->id, $challenge->empresa_id);
    }
}
