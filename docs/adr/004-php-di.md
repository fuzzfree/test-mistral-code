# 004. Use PHP-DI with autowiring for dependency injection

Date: 2026-12-06

## Status

Accepted (supersedes the manual wiring in
[ADR 001](001-simple-slim-routes.md))

## Context

With the layered structure ([ADR 003](003-layered-structure.md)), controllers
and services depend on abstractions (`Psr\SimpleCache\CacheInterface`,
`App\RemoteCall\HttpFetcher`, Valinor's `TreeMapper`). Slim route closures
cannot express these graphs cleanly, and manual construction in
`public/index.php` would scatter wiring logic.

Candidates evaluated:

- **PHP-DI** (`php-di/php-di ^7.1`): autowiring by default, closure and
  interface definitions, native Slim 4 integration via
  `AppFactory::setContainer()`, actively maintained.
- **Symfony DI**: powerful but a heavier config/compilation model than needed.
- **Laminas ServiceManager / Pimple**: more manual wiring, less autowiring.
- **Slim's built-in container**: deprecated and limited.

## Decision

We use PHP-DI 7 with autowiring enabled:

- Concrete classes (`WeatherController`, `WeatherReader`,
  `OpenMeteoClient`, `WeatherCodeProcessor`, `FileCache`) need no
  configuration - the container resolves constructor graphs automatically.
- Only three explicit definitions exist, for interfaces and external
  factories:
  - `HttpFetcher::class` -> autowire `BuiltInHttpFetcher`
  - `CacheInterface::class` -> factory creating `FileCache` in the system temp dir
  - `TreeMapper::class` -> factory building the Valinor mapper
- Slim routes resolve through the container:
  `HomeController::class` (single action) and
  `[WeatherController::class, 'weather']`.

## Consequences

- Services are constructed with typed, resolved dependencies; adding a
  constructor argument to a service usually requires no container change.
- Interface bindings are explicit in one place (`public/index.php`), keeping
  the composition root visible.
- Autowiring hides some wiring from grep; constructors are the source of
  truth, and PHPStan still validates every type.
- The container is not compiled/cached; if startup time ever matters, enable
  PHP-DI's compilation cache in `ContainerBuilder`.
