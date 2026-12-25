<?php

namespace App\Domain\Face;

final readonly class FaceVerificationRequest
{
    /**
     * @param  array<int, string>  $photos
     * @param  array<int, string>  $enrolledVectors
     */
    public function __construct(
        public array $photos,
        public string $challengeNonce,
        public string $challengeAction,
        public array $enrolledVectors = [],
    ) {}
}
