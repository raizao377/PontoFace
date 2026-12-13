<?php

namespace App\Domain\Face;

final readonly class FaceVerificationResult
{
    private function __construct(
        public FaceVerificationStatus $status,
        public bool $matched,
        public bool $livenessPassed,
        public ?float $score,
        public ?string $reason,
    ) {}

    public static function verified(float $score): self
    {
        return new self(FaceVerificationStatus::Verified, true, true, $score, null);
    }

    public static function rejected(
        string $reason,
        bool $matched = false,
        bool $livenessPassed = false,
        ?float $score = null,
    ): self {
        return new self(FaceVerificationStatus::Rejected, $matched, $livenessPassed, $score, $reason);
    }

    public static function livenessFailed(?float $score = null): self
    {
        return self::rejected('liveness_failed', true, false, $score);
    }

    public static function unavailable(string $reason = 'service_unavailable'): self
    {
        return new self(FaceVerificationStatus::Unavailable, false, false, null, $reason);
    }

    public function isVerified(): bool
    {
        return $this->status === FaceVerificationStatus::Verified
            && $this->matched
            && $this->livenessPassed;
    }

    public function isRejected(): bool
    {
        return $this->status === FaceVerificationStatus::Rejected;
    }

    public function isUnavailable(): bool
    {
        return $this->status === FaceVerificationStatus::Unavailable;
    }
}
