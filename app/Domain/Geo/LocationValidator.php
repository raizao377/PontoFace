<?php

namespace App\Domain\Geo;

use App\Models\Geo\Terminal;

interface LocationValidator
{
    public function validate(
        Terminal $terminal,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
        bool $isMockLocation,
    ): LocationValidationResult;
}
