<?php

declare(strict_types=1);

namespace App\Transfer;

final class OpenMeteoForecastTransfer
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly string $timezone,
        public readonly OpenMeteoCurrentTransfer $current,
    ) {
    }
}
