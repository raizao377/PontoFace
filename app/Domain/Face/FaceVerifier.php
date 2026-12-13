<?php

namespace App\Domain\Face;

interface FaceVerifier
{
    public function verify(FaceVerificationRequest $request): FaceVerificationResult;
}
