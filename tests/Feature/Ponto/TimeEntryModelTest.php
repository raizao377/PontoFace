<?php

namespace Tests\Feature\Ponto;

use App\Models\Empresa;
use App\Models\Ponto\TimeEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class TimeEntryModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_time_entries_are_insert_only(): void
    {
        $entry = TimeEntry::factory()->create();

        $this->expectException(LogicException::class);

        $entry->update(['match_score' => 0.5]);
    }

    public function test_time_entries_cannot_be_deleted(): void
    {
        $entry = TimeEntry::factory()->create();

        $this->expectException(LogicException::class);

        $entry->delete();
    }

    public function test_time_entries_store_no_biometric_data(): void
    {
        $columns = Schema::getColumnListing('time_entries');

        foreach (['photo', 'face_image', 'embedding', 'biometric', 'face_vector', 'image'] as $forbidden) {
            $this->assertNotContains($forbidden, $columns);
        }
    }

    public function test_hash_chain_is_linked_per_empresa(): void
    {
        $empresa = Empresa::factory()->create();
        $otherEmpresa = Empresa::factory()->create();

        $first = TimeEntry::factory()->create(['empresa_id' => $empresa->id]);
        $second = TimeEntry::factory()->create(['empresa_id' => $empresa->id]);
        $foreign = TimeEntry::factory()->create(['empresa_id' => $otherEmpresa->id]);

        $this->assertNull($first->previous_hash);
        $this->assertSame($first->hash, $second->previous_hash);
        $this->assertNotSame($first->hash, $second->hash);
        $this->assertNull($foreign->previous_hash);
    }

    public function test_every_entry_has_a_hash(): void
    {
        $entry = TimeEntry::factory()->create();

        $this->assertNotNull($entry->hash);
        $this->assertSame(64, strlen($entry->hash));
    }
}
