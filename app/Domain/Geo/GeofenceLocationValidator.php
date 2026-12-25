<?php

namespace App\Domain\Geo;

use App\Models\Geo\Terminal;

class GeofenceLocationValidator implements LocationValidator
{
    public function __construct(private readonly GeofenceValidator $geofenceValidator) {}

    public function validate(
        Terminal $terminal,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
        bool $isMockLocation,
    ): LocationValidationResult {
        if (! $terminal->active) {
            return new LocationValidationResult(false, 'terminal_inactive');
        }

        $result = $this->geofenceValidator->validate(
            terminalLatitude: (float) $terminal->latitude,
            terminalLongitude: (float) $terminal->longitude,
            terminalRadiusMeters: (float) $terminal->radius_meters,
            employeeLatitude: $latitude,
            employeeLongitude: $longitude,
            maximumAccuracyMeters: $terminal->maximum_accuracy_meters !== null
                ? (float) $terminal->maximum_accuracy_meters
                : null,
            actualAccuracyMeters: $accuracyMeters,
            isMockLocation: $isMockLocation,
        );

        return new LocationValidationResult($result->isAllowed, $result->reason);
    }
}
