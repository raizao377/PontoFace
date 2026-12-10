<?php

namespace App\Domain\Geo;

use InvalidArgumentException;

class HaversineCalculator
{
    private const EARTH_RADIUS_METERS = 6_371_000;

    public function distanceInMeters(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude,
    ): float {
        $this->validateCoordinate($originLatitude, -90.0, 90.0, 'latitude');
        $this->validateCoordinate($originLongitude, -180.0, 180.0, 'longitude');
        $this->validateCoordinate($destinationLatitude, -90.0, 90.0, 'latitude');
        $this->validateCoordinate($destinationLongitude, -180.0, 180.0, 'longitude');

        $latitudeDelta = deg2rad($destinationLatitude - $originLatitude);
        $longitudeDelta = deg2rad($destinationLongitude - $originLongitude);
        $originLatitudeRadians = deg2rad($originLatitude);
        $destinationLatitudeRadians = deg2rad($destinationLatitude);

        $a = (sin($latitudeDelta / 2) ** 2)
            + cos($originLatitudeRadians)
            * cos($destinationLatitudeRadians)
            * (sin($longitudeDelta / 2) ** 2);
        $a = max(0.0, min(1.0, $a));
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        $distance = self::EARTH_RADIUS_METERS * $c;

        return $distance < 0.000001 ? 0.0 : $distance;
    }

    private function validateCoordinate(float $coordinate, float $minimum, float $maximum, string $name): void
    {
        if (! is_finite($coordinate) || $coordinate < $minimum || $coordinate > $maximum) {
            throw new InvalidArgumentException("The {$name} must be between {$minimum} and {$maximum}.");
        }
    }
}
