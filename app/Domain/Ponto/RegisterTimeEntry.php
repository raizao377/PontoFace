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

    /**
     * @param  array<int, string>  $photos
     * @param  array<int, string>  $enrolledVectors
     */
    public function register(
        Empresa $empresa,
        User $collaborator,
        Terminal $terminal,
        string $deviceId,
        FaceChallenge $challenge,
        array $photos,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
        bool $isMockLocation,
        array $enrolledVectors = [],
    ): TimeEntryResult {
        if ($this->limiter->isBlocked($empresa->id, $collaborator->id, $deviceId)) {
            return TimeEntryResult::blocked();
        }

        if (! $this->challengeIsValid($challenge, $empresa, $collaborator, $deviceId, $terminal->id)) {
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
            new FaceVerificationRequest(
                photos: $photos,
                challengeNonce: $challenge->nonce,
                challengeAction: $challenge->action,
                enrolledVectors: $enrolledVectors,
            ),
        );

        if ($verification->isUnavailable()) {
            logger()->warning('face_verification_unavailable', [
                'empresa_id' => $empresa->id,
                'user_id' => $collaborator->id,
                'terminal_id' => $terminal->id,
                'device_id' => $deviceId,
                'challenge_id' => $challenge->id,
                'reason' => $verification->reason,
            ]);

            return TimeEntryResult::rejected('service_unavailable');
        }

        if (! $verification->isVerified()) {
            $this->limiter->recordFailure($empresa->id, $collaborator->id, $deviceId);

            logger()->info('face_verification_rejected', [
                'empresa_id' => $empresa->id,
                'user_id' => $collaborator->id,
                'terminal_id' => $terminal->id,
                'device_id' => $deviceId,
                'challenge_id' => $challenge->id,
                'reason' => $this->rejectionReason($verification),
                'matched' => $verification->matched,
                'liveness_passed' => $verification->livenessPassed,
                'score' => $verification->score,
            ]);

            return TimeEntryResult::rejected(
                $this->rejectionReason($verification),
                $this->limiter->isBlocked($empresa->id, $collaborator->id, $deviceId),
            );
        }

        $result = DB::transaction(function () use ($empresa, $collaborator, $terminal, $deviceId, $challenge, $verification): TimeEntryResult {
            Empresa::query()->whereKey($empresa->id)->lockForUpdate()->first();

            if (! $challenge->consume()) {
                return TimeEntryResult::rejected('challenge_invalid');
            }

            $entry = TimeEntry::query()->create([
                'empresa_id' => $empresa->id,
                'user_id' => $collaborator->id,
                'terminal_id' => $terminal->id,
                'device_id' => $deviceId,
                'recorded_at' => now(),
                'match_score' => $verification->score,
            ]);

            return TimeEntryResult::recorded($entry);
        });

        if ($result->recorded) {
            $this->limiter->clearFailures($empresa->id, $collaborator->id, $deviceId);
        }

        return $result;
    }

    private function challengeIsValid(
        FaceChallenge $challenge,
        Empresa $empresa,
        User $collaborator,
        string $deviceId,
        int $terminalId,
    ): bool {
        return $challenge->empresa_id === $empresa->id
            && $challenge->user_id === $collaborator->id
            && $challenge->device_id === $deviceId
            && ($challenge->terminal_id === null || (int) $challenge->terminal_id === $terminalId)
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
