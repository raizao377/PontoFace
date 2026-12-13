<?php

namespace App\Domain\Face;

class FakeFaceVerifier implements FaceVerifier
{
    public int $calls = 0;

    private FaceVerificationResult $result;

    public function __construct()
    {
        // Safe default: an unconfigured fake never approves a punch.
        $this->result = FaceVerificationResult::unavailable('fake_not_configured');
    }

    public function willVerify(float $score = 0.9): static
    {
        $this->result = FaceVerificationResult::verified($score);

        return $this;
    }

    public function willReject(string $reason = 'face_mismatch'): static
    {
        $this->result = FaceVerificationResult::rejected($reason);

        return $this;
    }

    public function willFailLiveness(?float $score = null): static
    {
        $this->result = FaceVerificationResult::livenessFailed($score);

        return $this;
    }

    public function willBeUnavailable(string $reason = 'service_unavailable'): static
    {
        $this->result = FaceVerificationResult::unavailable($reason);

        return $this;
    }

    public function verify(FaceVerificationRequest $request): FaceVerificationResult
    {
        $this->calls++;

        return $this->result;
    }
}
