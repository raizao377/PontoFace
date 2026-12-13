<?php

namespace App\Domain\Geo;

use InvalidArgumentException;

class GeofenceValidator
{
    public function __construct(
        private readonly HaversineCalculator $haversine = new HaversineCalculator,
    ) {}

    public function validate(
        float $terminalLatitude,
        float $terminalLongitude,
        float $terminalRadiusMeters,
        float $employeeLatitude,
        float $employeeLongitude,
        ?float $maximumAccuracyMeters,
        ?float $actualAccuracyMeters,
        bool $isMockLocation,
    ): GeofenceResult {
        if (! is_finite($terminalRadiusMeters) || $terminalRadiusMeters <= 0) {
            throw new InvalidArgumentException('The terminal radius must be greater than zero.');
        }

        if ($maximumAccuracyMeters !== null
            && (! is_finite($maximumAccuracyMeters) || $maximumAccuracyMeters < 0)) {
            throw new InvalidArgumentException('The maximum accuracy must be greater than or equal to zero.');
        }

        if ($actualAccuracyMeters !== null
            && (! is_finite($actualAccuracyMeters) || $actualAccuracyMeters < 0)) {
            throw new InvalidArgumentException('The actual accuracy must be greater than or equal to zero.');
        }

        if ($isMockLocation) {
            return new GeofenceResult(false, 0.0, 'mock_location');
        }

        $distance = $this->haversine->distanceInMeters(
            $terminalLatitude,
            $terminalLongitude,
            $employeeLatitude,
            $employeeLongitude,
        );

        if ($maximumAccuracyMeters !== null
            && $actualAccuracyMeters !== null
            && $actualAccuracyMeters > $maximumAccuracyMeters) {
            return new GeofenceResult(false, $distance, 'low_accuracy');
        }

        if ($distance > $terminalRadiusMeters) {
            return new GeofenceResult(false, $distance, 'outside_area');
        }

        return new GeofenceResult(true, $distance, null);
    }
}
