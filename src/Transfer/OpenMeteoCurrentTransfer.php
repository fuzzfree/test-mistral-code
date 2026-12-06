<?php

declare(strict_types=1);

namespace App\Transfer;

use CuyZ\Valinor\Mapper\Configurator\MapFromKey;

final class OpenMeteoCurrentTransfer
{
    public function __construct(
        public readonly string $time,
        #[MapFromKey('temperature_2m')]
        public readonly float $temperatureC,
        #[MapFromKey('apparent_temperature')]
        public readonly float $apparentTemperatureC,
        #[MapFromKey('relative_humidity_2m')]
        public readonly int $relativeHumidityPercent,
        #[MapFromKey('is_day')]
        public readonly int $isDay,
        public readonly float $precipitation,
        #[MapFromKey('weather_code')]
        public readonly int $weatherCode,
        #[MapFromKey('wind_speed_10m')]
        public readonly float $windSpeed,
        #[MapFromKey('wind_direction_10m')]
        public readonly int $windDirection,
    ) {
    }
}
