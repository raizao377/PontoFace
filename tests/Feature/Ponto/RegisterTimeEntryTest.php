<?php

namespace Tests\Feature\Ponto;

use App\Domain\Empresa\CurrentEmpresa;
use App\Domain\Face\FaceAttemptLimiter;
use App\Domain\Face\FaceVerifier;
use App\Domain\Face\FakeFaceVerifier;
use App\Domain\Ponto\RegisterTimeEntry;
use App\Domain\Ponto\TimeEntryResult;
use App\Models\Empresa;
use App\Models\Geo\Terminal;
use App\Models\Ponto\FaceChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTimeEntryTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
        app(CurrentEmpresa::class)->set($this->empresa);
    }

    public function test_t11_verified_face_records_a_time_entry(): void
    {
        $this->faceVerifier()->willVerify(0.92);

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();
        $challenge = $this->makeChallenge($user, 'device-1');

        $result = $this->register($user, $terminal, 'device-1', $challenge);

        $this->assertTrue($result->recorded);
        $this->assertSame('recorded', $result->reason);
        $this->assertNotNull($result->timeEntry);
        $this->assertDatabaseCount('time_entries', 1);
        $this->assertDatabaseHas('time_entries', [
            'empresa_id' => $this->empresa->id,
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'device_id' => 'device-1',
        ]);
        $this->assertTrue($challenge->fresh()->isUsed());
    }

    public function test_t12_unrecognized_face_does_not_record(): void
    {
        $this->faceVerifier()->willReject('face_mismatch');

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();

        $result = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

        $this->assertFalse($result->recorded);
        $this->assertSame('face_rejected', $result->reason);
        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_t13_three_collaborator_failures_block_temporarily(): void
    {
        $this->faceVerifier()->willReject('face_mismatch');

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $result = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

            $this->assertFalse($result->recorded);
        }

        $limiter = app(FaceAttemptLimiter::class);
        $this->assertTrue($limiter->isBlocked($this->empresa->id, $user->id, 'device-1'));

        $this->faceVerifier()->willVerify(0.95);

        $blocked = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

        $this->assertTrue($blocked->blocked);
        $this->assertFalse($blocked->recorded);
        $this->assertSame('blocked', $blocked->reason);
        $this->assertDatabaseCount('time_entries', 0);

        $this->travel((int) config('face.block_minutes') + 1)->minutes();

        $this->assertFalse($limiter->isBlocked($this->empresa->id, $user->id, 'device-1'));

        $unblocked = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

        $this->assertTrue($unblocked->recorded);
        $this->assertDatabaseCount('time_entries', 1);
    }

    public function test_t13_device_failures_block_the_device_for_other_collaborators(): void
    {
        $this->faceVerifier()->willReject('face_mismatch');

        $terminal = Terminal::factory()->create();
        $firstUser = User::factory()->create();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->register($firstUser, $terminal, 'shared-device', $this->makeChallenge($firstUser, 'shared-device'));
        }

        $this->faceVerifier()->willVerify(0.95);

        $secondUser = User::factory()->create();

        $blocked = $this->register($secondUser, $terminal, 'shared-device', $this->makeChallenge($secondUser, 'shared-device'));

        $this->assertTrue($blocked->blocked);
        $this->assertFalse($blocked->recorded);

        $otherDevice = $this->register($secondUser, $terminal, 'other-device', $this->makeChallenge($secondUser, 'other-device'));

        $this->assertTrue($otherDevice->recorded);
        $this->assertDatabaseCount('time_entries', 1);
    }

    public function test_t14_failed_liveness_does_not_record(): void
    {
        $this->faceVerifier()->willFailLiveness();

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();

        $result = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

        $this->assertFalse($result->recorded);
        $this->assertSame('liveness_rejected', $result->reason);
        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_unavailable_face_service_never_approves(): void
    {
        $this->faceVerifier()->willBeUnavailable();

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();

        $result = $this->register($user, $terminal, 'device-1', $this->makeChallenge($user, 'device-1'));

        $this->assertFalse($result->recorded);
        $this->assertSame('service_unavailable', $result->reason);
        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_a_used_challenge_cannot_be_replayed(): void
    {
        $this->faceVerifier()->willVerify(0.9);

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();
        $challenge = $this->makeChallenge($user, 'device-1');

        $first = $this->register($user, $terminal, 'device-1', $challenge);
        $this->assertTrue($first->recorded);

        $replay = $this->register($user, $terminal, 'device-1', $challenge->fresh());

        $this->assertFalse($replay->recorded);
        $this->assertSame('challenge_invalid', $replay->reason);
        $this->assertDatabaseCount('time_entries', 1);
    }

    public function test_an_expired_challenge_is_rejected(): void
    {
        $this->faceVerifier()->willVerify(0.9);

        $user = User::factory()->create();
        $terminal = Terminal::factory()->create();
        $challenge = $this->makeChallenge($user, 'device-1', now()->subMinute());

        $result = $this->register($user, $terminal, 'device-1', $challenge);

        $this->assertFalse($result->recorded);
        $this->assertSame('challenge_invalid', $result->reason);
        $this->assertDatabaseCount('time_entries', 0);
    }

    private function faceVerifier(): FakeFaceVerifier
    {
        /** @var FakeFaceVerifier $verifier */
        $verifier = app(FaceVerifier::class);

        return $verifier;
    }

    private function makeChallenge(User $user, string $deviceId, ?\DateTimeInterface $expiresAt = null): FaceChallenge
    {
        return FaceChallenge::factory()->create([
            'empresa_id' => $this->empresa->id,
            'user_id' => $user->id,
            'device_id' => $deviceId,
            'expires_at' => $expiresAt ?? now()->addMinutes(5),
        ]);
    }

    private function register(
        User $user,
        Terminal $terminal,
        string $deviceId,
        FaceChallenge $challenge,
    ): TimeEntryResult {
        return app(RegisterTimeEntry::class)->register(
            empresa: $this->empresa,
            collaborator: $user,
            terminal: $terminal,
            deviceId: $deviceId,
            challenge: $challenge,
            photos: ['base64-photo-1', 'base64-photo-2'],
            latitude: -23.5505,
            longitude: -46.6333,
            accuracyMeters: 10.0,
            isMockLocation: false,
        );
    }
}
