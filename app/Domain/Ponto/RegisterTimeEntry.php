<?php

namespace App\Domain\Ponto;

use App\Domain\Face\FaceAttemptLimiter;
use App\Domain\Face\FaceVerificationRequest;
use App\Domain\Face\FaceVerificationResult;
use App\Domain\Face\FaceVerifier;
use App\Domain\Geo\LocationValidator;
use App\Models\Empresa;
use App\Models\Geo\Terminal;
use App\Models\Ponto\FaceChallenge;
use App\Models\Ponto\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterTimeEntry
{
    public function __construct(
        private readonly FaceVerifier $faceVerifier,
        private readonly LocationValidator $locationValidator,
        private readonly FaceAttemptLimiter $limiter,
    ) {}

    public function register(
        Empresa $empresa,
        User $collaborator,
        Terminal $terminal,
        string $deviceId,
        FaceChallenge $challenge,
        string $photo,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
        bool $isMockLocation,
    ): TimeEntryResult {
        if ($this->limiter->isBlocked($empresa->id, $collaborator->id, $deviceId)) {
            return TimeEntryResult::blocked();
        }

        if (! $this->challengeIsValid($challenge, $empresa, $collaborator, $deviceId)) {
            return TimeEntryResult::rejected('challenge_invalid');
        }

        $location = $this->locationValidator->validate(
            $terminal,
            $latitude,
            $longitude,
            $accuracyMeters,
            $isMockLocation,
        );

        if (! $location->isAllowed) {
            return TimeEntryResult::rejected('location_rejected');
        }

        $verification = $this->faceVerifier->verify(
            new FaceVerificationRequest($photo, $challenge->nonce),
        );

        if (! $verification->isVerified()) {
            $this->limiter->recordFailure($empresa->id, $collaborator->id, $deviceId);

            return TimeEntryResult::rejected(
                $this->rejectionReason($verification),
                $this->limiter->isBlocked($empresa->id, $collaborator->id, $deviceId),
            );
        }

        $this->limiter->clearFailures($empresa->id, $collaborator->id, $deviceId);

        $challenge->consume();

        $entry = DB::transaction(function () use ($empresa, $collaborator, $terminal, $deviceId, $verification): TimeEntry {
            Empresa::query()->whereKey($empresa->id)->lockForUpdate()->first();

            return TimeEntry::query()->create([
                'empresa_id' => $empresa->id,
                'user_id' => $collaborator->id,
                'terminal_id' => $terminal->id,
                'device_id' => $deviceId,
                'recorded_at' => now(),
                'match_score' => $verification->score,
            ]);
        });

        return TimeEntryResult::recorded($entry);
    }

    private function challengeIsValid(
        FaceChallenge $challenge,
        Empresa $empresa,
        User $collaborator,
        string $deviceId,
    ): bool {
        return $challenge->empresa_id === $empresa->id
            && $challenge->user_id === $collaborator->id
            && $challenge->device_id === $deviceId
            && $challenge->isUsable();
    }

    private function rejectionReason(FaceVerificationResult $verification): string
    {
        if ($verification->isUnavailable()) {
            return 'service_unavailable';
        }

        if ($verification->reason === 'liveness_failed') {
            return 'liveness_rejected';
        }

        return 'face_rejected';
    }
}
