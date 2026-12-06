# test-mistral-code

- Simple Slim PHP app to fetch weather data for Volos (Greece) from https://open-meteo.com/en/docs
- Use latest Slim version
- Use latest PHP version with Strict Types
- Use latest PHPStan version with Level 9
- Use latest PHPUnit
- Use latest PHP Coding Standards Fixer with the [PSR12](https://cs.symfony.com/doc/ruleSets/PSR12.html) rule set
- Layered structure: `Controller`, `Transfer`, `Persistence`, `Business`, `RemoteCall` — layers communicate through transfer objects
- Use [PHP-DI](https://php-di.org/) with autowiring
- Use [Valinor](https://valinor-php.dev/latest/) to map raw data into transfer objects

## Getting started

Requirements: PHP 8.5+ and Composer.

```bash
composer install

# run static analysis (level 9)
composer stan

# check code style ([PSR12](https://cs.symfony.com/doc/ruleSets/PSR12.html))
composer cs-check

# fix code style ([PSR12](https://cs.symfony.com/doc/ruleSets/PSR12.html))
composer cs-fix

# run the test suite
composer test

# start the app
php -S localhost:8080 public/index.php
```

## Endpoints

| Route          | Description                                            |
|----------------|--------------------------------------------------------|
| `GET /`        | Service info                                           |
| `GET /weather` | Current weather for Volos, Greece (Open-Meteo API)     |

Example:

```bash
php -S localhost:8080 public/index.php
curl http://localhost:8080/weather
```

`GET /` returns:

```json
{"ok":true,"endpoints":["\/weather"]}
```

`GET /weather` returns a JSON payload built from the Open-Meteo
[forecast API](https://open-meteo.com/en/docs), including temperature,
apparent temperature, humidity, precipitation, WMO weather code with a human
description, day/night flag, and wind speed/direction, using the
`Europe/Athens` timezone:

```json
{
    "latitude": 39.364506,
    "longitude": 22.960554,
    "timezone": "Europe/Athens",
    "time": "2026-11-21T23:00",
    "current": {
        "temperature_c": 15.6,
        "apparent_temperature_c": 13.3,
        "relative_humidity_percent": 56,
        "precipitation_mm": 0,
        "weather_code": 2,
        "description": "Partly cloudy",
        "is_day": false,
        "wind_speed_kmh": 10.3,
        "wind_direction_deg": 348
    }
}
```

## Caching

`GET /weather` responses are cached on disk for **5 minutes** (300 seconds)
to avoid hitting the Open-Meteo API on every request:

- `src/Persistence/FileCache.php` — small PSR-16 (`psr/simple-cache`) file
  cache: each entry is a serialized payload with its expiry stored as a hashed
  file in the cache directory (default: `sys_get_temp_dir()/test-mistral-code-cache`);
  expired entries are removed on first access
- `src/Business/Weather/WeatherReader.php` — serves `WeatherTransfer` from the
  cache when fresh; after the TTL elapses it refetches from Open-Meteo,
  deletes the expired file, and stores the new result

## Architecture

The app is layered; every boundary is crossed with transfer objects:

```
Controller  →  Business  →  RemoteCall
                  ↕             ↕
              Transfer      Transfer
                  ↕
             Persistence
```

See [ADR 003](docs/adr/003-layered-structure.md),
[ADR 004](docs/adr/004-php-di.md) and
[ADR 005](docs/adr/005-transfer-objects.md).

## Layout

- `public/index.php` — front controller: builds the PHP-DI container, registers Slim routes
- `src/Controller/` — HTTP controllers (thin: request in, transfer out)
- `src/Business/` — application logic: readers, processors, models
- `src/Transfer/` — transfer objects crossing layer boundaries (Valinor-mapped)
- `src/Persistence/` — internal storage access (PSR-16 file cache)
- `src/RemoteCall/` — remote API integrations (Open-Meteo client, HTTP fetcher)
- `tests/` — PHPUnit tests (mapping, caching, business logic, DTO shapes)
- `.php-cs-fixer.dist.php` — [PHP-CS-Fixer](https://cs.symfony.com/) config with the `@PSR12` rule set
- `docs/adr/` — architecture decision records ([001](docs/adr/001-simple-slim-routes.md), [002](docs/adr/002-custom-file-cache.md), [003](docs/adr/003-layered-structure.md), [004](docs/adr/004-php-di.md), [005](docs/adr/005-transfer-objects.md))
