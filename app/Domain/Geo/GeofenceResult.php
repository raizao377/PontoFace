<?php

namespace App\Domain\Geo;

final readonly class GeofenceResult
{
    public function __construct(
        public bool $isAllowed,
        public float $distanceMeters,
        public ?string $reason = null,
    ) {}
}
