<?php

namespace App\Domain\Face;

/**
 * Default binding outside the testing environment.
 *
 * The HTTP integration with the internal Python face service is scheduled for
 * the integration stage. Until it exists, this implementation reports the
 * service as unavailable so that a punch is never approved on a missing or
 * failing verification.
 */
class RemoteFaceVerifier implements FaceVerifier
{
    public function verify(FaceVerificationRequest $request): FaceVerificationResult
    {
        return FaceVerificationResult::unavailable('face_service_not_configured');
    }
}
