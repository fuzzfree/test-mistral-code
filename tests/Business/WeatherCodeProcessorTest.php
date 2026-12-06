<?php

declare(strict_types=1);

namespace Tests\Business;

use App\Business\Weather\WeatherCodeProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WeatherCodeProcessorTest extends TestCase
{
    #[DataProvider('describeProvider')]
    public function testDescribe(int $code, string $expected): void
    {
        self::assertSame($expected, (new WeatherCodeProcessor())->describe($code));
    }

    /** @return array<string, array{0: int, 1: string}> */
    public static function describeProvider(): array
    {
        return [
            'clear' => [0, 'Clear sky'],
            'snow grains' => [77, 'Snow grains'],
            'thunderstorm with heavy hail' => [99, 'Thunderstorm with heavy hail'],
            'unknown' => [42, 'Unknown'],
        ];
    }
}
