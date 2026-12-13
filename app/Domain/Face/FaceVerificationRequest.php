<?php

namespace App\Domain\Face;

final readonly class FaceVerificationRequest
{
    /**
     * @param  array<int, string>  $enrolledVectors
     */
    public function __construct(
        public string $photo,
        public string $challengeNonce,
        public array $enrolledVectors = [],
    ) {}
}
