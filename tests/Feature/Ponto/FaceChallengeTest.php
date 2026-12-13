<?php

namespace Tests\Feature\Ponto;

use App\Models\Ponto\FaceChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaceChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_challenge_can_only_be_consumed_once(): void
    {
        $challenge = FaceChallenge::factory()->create(['expires_at' => now()->addMinutes(5)]);

        $this->assertTrue($challenge->consume());
        $this->assertTrue($challenge->fresh()->isUsed());
        $this->assertFalse($challenge->fresh()->consume());
    }

    public function test_an_expired_challenge_cannot_be_consumed(): void
    {
        $challenge = FaceChallenge::factory()->create(['expires_at' => now()->subMinute()]);

        $this->assertFalse($challenge->isUsable());
        $this->assertFalse($challenge->consume());
        $this->assertFalse($challenge->fresh()->isUsed());
    }
}
