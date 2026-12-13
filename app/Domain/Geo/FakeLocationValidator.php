<?php

namespace App\Domain\Geo;

use App\Models\Geo\Terminal;

/**
 * Placeholder location validator used while the punch flow is wired to the
 * face verification stage. It will be replaced by a geofence-backed
 * implementation once the endpoint integration lands.
 */
class FakeLocationValidator implements LocationValidator
{
    public function __construct(
        private LocationValidationResult $result = new LocationValidationResult(true),
    ) {}

    public function alwaysAllow(): static
    {
        $this->result = new LocationValidationResult(true);

        return $this;
    }

    public function alwaysDeny(string $reason = 'outside_area'): static
    {
        $this->result = new LocationValidationResult(false, $reason);

        return $this;
    }

    public function validate(
        Terminal $terminal,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
        bool $isMockLocation,
    ): LocationValidationResult {
        return $this->result;
    }
}
