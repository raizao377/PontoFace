<?php

namespace Tests\Unit\Face;

use App\Domain\Face\FaceVerificationResult;
use App\Domain\Face\FaceVerificationStatus;
use PHPUnit\Framework\TestCase;

class FaceVerificationResultTest extends TestCase
{
    public function test_a_verified_result_requires_a_matching_live_face(): void
    {
        $result = FaceVerificationResult::verified(0.94);

        $this->assertTrue($result->isVerified());
        $this->assertSame(FaceVerificationStatus::Verified, $result->status);
        $this->assertFalse($result->isUnavailable());
    }

    public function test_an_unavailable_service_never_approves(): void
    {
        $result = FaceVerificationResult::unavailable();

        $this->assertFalse($result->isVerified());
        $this->assertTrue($result->isUnavailable());
        $this->assertSame(FaceVerificationStatus::Unavailable, $result->status);
    }

    public function test_a_liveness_failure_is_never_verified(): void
    {
        $result = FaceVerificationResult::livenessFailed(0.9);

        $this->assertFalse($result->isVerified());
        $this->assertTrue($result->isRejected());
        $this->assertFalse($result->livenessPassed);
    }

    public function test_a_plain_rejection_is_never_verified(): void
    {
        $result = FaceVerificationResult::rejected('face_mismatch');

        $this->assertFalse($result->isVerified());
        $this->assertTrue($result->isRejected());
        $this->assertSame('face_mismatch', $result->reason);
    }
}
