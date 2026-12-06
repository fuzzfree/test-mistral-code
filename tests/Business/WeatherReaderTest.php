<?php

declare(strict_types=1);

namespace Tests\Business;

use App\Business\Weather\WeatherCodeProcessor;
use App\Business\Weather\WeatherReader;
use App\Persistence\FileCache;
use App\RemoteCall\OpenMeteoClient;
use App\Transfer\WeatherTransfer;
use CuyZ\Valinor\MapperBuilder;
use PHPUnit\Framework\TestCase;
use Tests\RemoteCall\FakeHttpFetcher;

final class WeatherReaderTest extends TestCase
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

    private string $cacheDirectory = '';

    protected function tearDown(): void
    {
        if ('' === $this->cacheDirectory || !is_dir($this->cacheDirectory)) {
            return;
        }

        /** @var list<string> $files */
        $files = glob($this->cacheDirectory . '/*.cache') ?: [];

        foreach ($files as $file) {
            @unlink($file);
        }

        @rmdir($this->cacheDirectory);
    }

    public function testFetchesAndCachesOnMiss(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor()] = self::FIXTURE;
        $reader = $this->reader($fetcher, new FileCache($this->cacheDir()));

        $weather = $reader->currentForVolos();

        self::assertSame(39.3622, $weather->latitude);
        self::assertSame(22.9421, $weather->longitude);
        self::assertSame('Europe/Athens', $weather->timezone);
        self::assertSame('2026-02-14T12:15', $weather->time);
        self::assertSame(13.4, $weather->temperatureC);
        self::assertSame(12.1, $weather->apparentTemperatureC);
        self::assertSame(71, $weather->relativeHumidityPercent);
        self::assertSame(0.2, $weather->precipitationMm);
        self::assertSame(80, $weather->weatherCode);
        self::assertSame('Slight rain showers', $weather->description);
        self::assertTrue($weather->isDay);
        self::assertSame(18.3, $weather->windSpeedKmh);
        self::assertSame(292, $weather->windDirectionDeg);
        self::assertCount(1, $fetcher->requests);
    }

    public function testSecondCallIsServedFromCache(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor()] = self::FIXTURE;
        $cache = new FileCache($this->cacheDir());
        $reader = $this->reader($fetcher, $cache);

        $first = $reader->currentForVolos();
        $second = $reader->currentForVolos();

        self::assertEquals($first, $second);
        self::assertCount(1, $fetcher->requests);
    }

    public function testExpiredEntryTriggersRefetch(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor()] = self::FIXTURE;
        $reader = $this->reader($fetcher, new FileCache($this->cacheDir()), 0);

        $reader->currentForVolos();
        $reader->currentForVolos();

        self::assertCount(2, $fetcher->requests);
    }

    public function testHitReturnsCachedWeatherWithoutFetching(): void
    {
        $fetcher = new FakeHttpFetcher();
        $cache = new FileCache($this->cacheDir());
        $cached = new WeatherTransfer(
            latitude: 39.3622,
            longitude: 22.9421,
            timezone: 'Europe/Athens',
            time: '2026-02-14T12:15',
            temperatureC: 1.0,
            apparentTemperatureC: 1.0,
            relativeHumidityPercent: 50,
            precipitationMm: 0.0,
            weatherCode: 0,
            description: 'Clear sky',
            isDay: true,
            windSpeedKmh: 1.0,
            windDirectionDeg: 1,
        );
        $cache->set(WeatherReader::CACHE_KEY, $cached);
        $reader = $this->reader($fetcher, $cache);

        self::assertEquals($cached, $reader->currentForVolos());
        self::assertCount(0, $fetcher->requests);
    }

    public function testCustomTtlIsPassedToCache(): void
    {
        $fetcher = new FakeHttpFetcher();
        $fetcher->responses[$this->urlFor()] = self::FIXTURE;
        $cache = new FileCache($this->cacheDir());
        $reader = $this->reader($fetcher, $cache, 0);

        $reader->currentForVolos();

        self::assertFalse($cache->has(WeatherReader::CACHE_KEY));
        self::assertNull($cache->get(WeatherReader::CACHE_KEY));
    }

    private function reader(
        FakeHttpFetcher $fetcher,
        FileCache $cache,
        int $ttlSeconds = WeatherReader::CACHE_TTL_SECONDS,
    ): WeatherReader {
        $mapper = (new MapperBuilder())->allowSuperfluousKeys()->mapper();

        return new WeatherReader(
            $cache,
            new OpenMeteoClient($fetcher, $mapper),
            new WeatherCodeProcessor(),
            $ttlSeconds,
        );
    }

    private function cacheDir(): string
    {
        $this->cacheDirectory = sys_get_temp_dir() . '/weather-reader-test-' . uniqid('', true);

        return $this->cacheDirectory;
    }

    private function urlFor(): string
    {
        return sprintf(
            'https://api.open-meteo.com/v1/forecast?current=temperature_2m%%2Capparent_temperature%%2Crelative_humidity_2m%%2Cis_day%%2Cprecipitation%%2Cweather_code%%2Cwind_speed_10m%%2Cwind_direction_10m&timezone=Europe%%2FAthens&latitude=%F&longitude=%F',
            OpenMeteoClient::VOLOS_LATITUDE,
            OpenMeteoClient::VOLOS_LONGITUDE,
        );
    }
}
