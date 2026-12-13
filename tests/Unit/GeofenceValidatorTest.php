<?php

namespace Tests\Unit;

use App\Domain\Geo\GeofenceValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GeofenceValidatorTest extends TestCase
{
    public function test_accepts_location_inside_terminal_radius_for_t01(): void
    {
        $validator = new GeofenceValidator;

        $result = $validator->validate(
            terminalLatitude: -23.5505,
            terminalLongitude: -46.6333,
            terminalRadiusMeters: 100,
            employeeLatitude: -23.5505,
            employeeLongitude: -46.6333,
            maximumAccuracyMeters: null,
            actualAccuracyMeters: null,
            isMockLocation: false,
        );

        $this->assertTrue($result->isAllowed);
        $this->assertSame(0.0, $result->distanceMeters);
    }

    public function test_rejects_location_outside_terminal_radius_for_t02(): void
    {
        $validator = new GeofenceValidator;

        $result = $validator->validate(
            terminalLatitude: -23.5505,
            terminalLongitude: -46.6333,
            terminalRadiusMeters: 100,
            employeeLatitude: -23.5605,
            employeeLongitude: -46.6333,
            maximumAccuracyMeters: null,
            actualAccuracyMeters: null,
            isMockLocation: false,
        );

        $this->assertFalse($result->isAllowed);
    }

    public function test_accepts_location_exactly_at_terminal_boundary_for_t03(): void
    {
        $validator = new GeofenceValidator;

        $distance = 100.0;
        $latitudeOffset = $distance / 111195.0;

        $result = $validator->validate(
            terminalLatitude: 0.0,
            terminalLongitude: 0.0,
            terminalRadiusMeters: $distance,
            employeeLatitude: $latitudeOffset,
            employeeLongitude: 0.0,
            maximumAccuracyMeters: null,
            actualAccuracyMeters: null,
            isMockLocation: false,
        );

        $this->assertTrue($result->isAllowed);
    }

    public function test_rejects_mock_location_before_camera_opens_for_t04(): void
    {
        $validator = new GeofenceValidator;

        $result = $validator->validate(
            terminalLatitude: -23.5505,
            terminalLongitude: -46.6333,
            terminalRadiusMeters: 100,
            employeeLatitude: -23.5505,
            employeeLongitude: -46.6333,
            maximumAccuracyMeters: null,
            actualAccuracyMeters: null,
            isMockLocation: true,
        );

        $this->assertFalse($result->isAllowed);
        $this->assertSame('mock_location', $result->reason);
    }

    public function test_rejects_location_when_accuracy_exceeds_limit_for_t05(): void
    {
        $validator = new GeofenceValidator;

        $result = $validator->validate(
            terminalLatitude: -23.5505,
            terminalLongitude: -46.6333,
            terminalRadiusMeters: 100,
            employeeLatitude: -23.5505,
            employeeLongitude: -46.6333,
            maximumAccuracyMeters: 20,
            actualAccuracyMeters: 21,
            isMockLocation: false,
        );

        $this->assertFalse($result->isAllowed);
        $this->assertSame('low_accuracy', $result->reason);
    }

    public function test_rejects_invalid_terminal_radius_for_t06(): void
    {
        $validator = new GeofenceValidator;

        $this->expectException(InvalidArgumentException::class);

        $validator->validate(
            terminalLatitude: -23.5505,
            terminalLongitude: -46.6333,
            terminalRadiusMeters: 0,
            employeeLatitude: -23.5505,
            employeeLongitude: -46.6333,
            maximumAccuracyMeters: null,
            actualAccuracyMeters: null,
            isMockLocation: false,
        );
    }
}
