<?php

namespace App\Domain\Geo;

final readonly class LocationValidationResult
{
    public function __construct(
        public bool $isAllowed,
        public ?string $reason = null,
    ) {}
}
