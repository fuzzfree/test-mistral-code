<?php

declare(strict_types=1);

namespace App\RemoteCall;

use App\Transfer\OpenMeteoForecastTransfer;
use CuyZ\Valinor\Mapper\TreeMapper;
use JsonException;
use RuntimeException;
use Throwable;

use function is_array;
use function json_decode;
use function sprintf;
use function trim;

use const JSON_THROW_ON_ERROR;

final class OpenMeteoClient
{
    public const VOLOS_LATITUDE = 39.3622;

    public const VOLOS_LONGITUDE = 22.9421;

    private const API_URL = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(
        private readonly HttpFetcher $fetcher,
        private readonly TreeMapper $mapper,
    ) {
    }

    public function forecast(float $latitude, float $longitude): OpenMeteoForecastTransfer
    {
        $url = sprintf(
            '%s?current=temperature_2m%%2Capparent_temperature%%2Crelative_humidity_2m%%2Cis_day%%2Cprecipitation%%2Cweather_code%%2Cwind_speed_10m%%2Cwind_direction_10m&timezone=Europe%%2FAthens&latitude=%F&longitude=%F',
            self::API_URL,
            $latitude,
            $longitude,
        );

        return $this->hydrate(trim($this->fetcher->get($url)));
    }

    private function hydrate(string $payload): OpenMeteoForecastTransfer
    {
        try {
            /** @var mixed $decoded */
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Open-Meteo returned invalid JSON', 0, $exception);
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('Open-Meteo response is not a JSON object');
        }

        try {
            /** @var OpenMeteoForecastTransfer $mapped */
            $mapped = $this->mapper->map(OpenMeteoForecastTransfer::class, $decoded);
        } catch (Throwable $exception) {
            throw new RuntimeException('Open-Meteo response could not be mapped', 0, $exception);
        }

        return $mapped;
    }
}
