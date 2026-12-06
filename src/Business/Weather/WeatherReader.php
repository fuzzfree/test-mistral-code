<?php

declare(strict_types=1);

namespace App\Business\Weather;

use App\RemoteCall\OpenMeteoClient;
use App\Transfer\WeatherTransfer;
use Psr\SimpleCache\CacheInterface;

final class WeatherReader
{
    public const CACHE_KEY = 'volos-current-weather';

    public const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly OpenMeteoClient $client,
        private readonly WeatherCodeProcessor $codes,
        private readonly int $ttlSeconds = self::CACHE_TTL_SECONDS,
    ) {
    }

    public function currentForVolos(): WeatherTransfer
    {
        $cached = $this->cache->get(self::CACHE_KEY);

        if ($cached instanceof WeatherTransfer) {
            return $cached;
        }

        $forecast = $this->client->forecast(OpenMeteoClient::VOLOS_LATITUDE, OpenMeteoClient::VOLOS_LONGITUDE);
        $current = $forecast->current;

        $weather = new WeatherTransfer(
            latitude: $forecast->latitude,
            longitude: $forecast->longitude,
            timezone: $forecast->timezone,
            time: $current->time,
            temperatureC: $current->temperatureC,
            apparentTemperatureC: $current->apparentTemperatureC,
            relativeHumidityPercent: $current->relativeHumidityPercent,
            precipitationMm: $current->precipitation,
            weatherCode: $current->weatherCode,
            description: $this->codes->describe($current->weatherCode),
            isDay: 1 === $current->isDay,
            windSpeedKmh: round($current->windSpeed, 1),
            windDirectionDeg: $current->windDirection,
        );

        $this->cache->set(self::CACHE_KEY, $weather, $this->ttlSeconds);

        return $weather;
    }
}
