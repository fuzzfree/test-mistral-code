<?php

declare(strict_types=1);

namespace Tests\RemoteCall;

use App\RemoteCall\OpenMeteoClient;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OpenMeteoClientTest extends TestCase
{
    private const FIXTURE = <<<'JSON'
        {
            "latitude": 39.3622,
            "longitude": 22.9421,
            "timezone": "Europe/Athens",
            "current": {
                "time": "2026-02-14T12:15",
                "temperature_2m": 13.4,
                "apparent_temperature": 12.1,
                "relative_humidity_2m": 71,
                "is_day": 1,
                "precipitation": 0.2,
                "weather_code": 80,
                "wind_speed_10m": 18.34,
                "wind_direction_10m": 292
            }
        }
        JSON;

    private TreeMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = (new MapperBuilder())->allowSuperfluousKeys()->mapper();
    }

    public function testForecastMapsResponseIntoTransfer(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor(39.0, 22.0)] = self::FIXTURE;
        $client = new OpenMeteoClient($fetcher, $this->mapper);

        $forecast = $client->forecast(39.0, 22.0);

        self::assertSame(39.3622, $forecast->latitude);
        self::assertSame(22.9421, $forecast->longitude);
        self::assertSame('Europe/Athens', $forecast->timezone);
        self::assertSame('2026-02-14T12:15', $forecast->current->time);
        self::assertSame(13.4, $forecast->current->temperatureC);
        self::assertSame(12.1, $forecast->current->apparentTemperatureC);
        self::assertSame(71, $forecast->current->relativeHumidityPercent);
        self::assertSame(1, $forecast->current->isDay);
        self::assertSame(0.2, $forecast->current->precipitation);
        self::assertSame(80, $forecast->current->weatherCode);
        self::assertSame(18.34, $forecast->current->windSpeed);
        self::assertSame(292, $forecast->current->windDirection);
    }

    public function testSuperfluousKeysAreIgnored(): void
    {
        $payload = '{"latitude": 1.0, "longitude": 2.0, "timezone": "UTC", "elevation": 12.0, "current": {"time": "t", "temperature_2m": 1.0, "apparent_temperature": 1.0, "relative_humidity_2m": 1, "is_day": 1, "precipitation": 0.0, "weather_code": 0, "wind_speed_10m": 1.0, "wind_direction_10m": 0, "interval": 900}}';
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor(39.0, 22.0)] = $payload;
        $client = new OpenMeteoClient($fetcher, $this->mapper);

        $forecast = $client->forecast(39.0, 22.0);

        self::assertSame(1.0, $forecast->latitude);
    }

    public function testInvalidJsonIsRejected(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor(39.0, 22.0)] = 'not json';
        $client = new OpenMeteoClient($fetcher, $this->mapper);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('invalid JSON');

        $client->forecast(39.0, 22.0);
    }

    public function testMissingFieldIsRejected(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor(39.0, 22.0)] = '{"latitude": 1, "longitude": 2, "timezone": "UTC", "current": {"time": "t"}}';
        $client = new OpenMeteoClient($fetcher, $this->mapper);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('could not be mapped');

        $client->forecast(39.0, 22.0);
    }

    private function urlFor(float $latitude, float $longitude): string
    {
        return sprintf(
            'https://api.open-meteo.com/v1/forecast?current=temperature_2m%%2Capparent_temperature%%2Crelative_humidity_2m%%2Cis_day%%2Cprecipitation%%2Cweather_code%%2Cwind_speed_10m%%2Cwind_direction_10m&timezone=Europe%%2FAthens&latitude=%F&longitude=%F',
            $latitude,
            $longitude,
        );
    }
}
