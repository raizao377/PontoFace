<?php

namespace Tests\Unit;

use App\Domain\Geo\HaversineCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HaversineCalculatorTest extends TestCase
{
    public function test_returns_zero_meters_for_the_same_coordinates(): void
    {
        $calculator = new HaversineCalculator;

        $distance = $calculator->distanceInMeters(-23.5505, -46.6333, -23.5505, -46.6333);

        $this->assertSame(0.0, $distance);
    }

    public function test_calculates_the_distance_between_london_and_paris_for_t07(): void
    {
        $calculator = new HaversineCalculator;

        $distance = $calculator->distanceInMeters(51.5074, -0.1278, 48.8566, 2.3522);

        $this->assertEqualsWithDelta(343556.0, $distance, 1000.0);
    }

    public function test_calculates_one_degree_on_the_equator_for_t07(): void
    {
        $calculator = new HaversineCalculator;

        $distance = $calculator->distanceInMeters(0.0, 0.0, 0.0, 1.0);

        $this->assertEqualsWithDelta(111195.0, $distance, 1.0);
    }

    public function test_calculates_the_shortest_distance_across_the_dateline_for_t07(): void
    {
        $calculator = new HaversineCalculator;

        $distance = $calculator->distanceInMeters(0.0, 179.0, 0.0, -179.0);

        $this->assertEqualsWithDelta(222390.0, $distance, 1.0);
    }

    #[DataProvider('invalidCoordinates')]
    public function test_rejects_coordinates_outside_valid_ranges_for_t07(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude,
    ): void {
        $calculator = new HaversineCalculator;

        $this->expectException(InvalidArgumentException::class);

        $calculator->distanceInMeters(
            $originLatitude,
            $originLongitude,
            $destinationLatitude,
            $destinationLongitude,
        );
    }

    /**
     * @return array<string, array{float, float, float, float}>
     */
    public static function invalidCoordinates(): array
    {
        return [
            'latitude above range' => [91.0, 0.0, 0.0, 0.0],
            'latitude below range' => [-91.0, 0.0, 0.0, 0.0],
            'longitude above range' => [0.0, 181.0, 0.0, 0.0],
            'longitude below range' => [0.0, -181.0, 0.0, 0.0],
            'non-finite latitude' => [NAN, 0.0, 0.0, 0.0],
            'infinite longitude' => [0.0, INF, 0.0, 0.0],
        ];
    }
}
