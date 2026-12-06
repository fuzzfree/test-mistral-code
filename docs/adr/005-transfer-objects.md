# 005. Transfer objects mapped with Valinor

Date: 2026-12-06

## Status

Accepted

## Context

Layers communicate through data ([ADR 003](003-layered-structure.md)). Until
now, raw Open-Meteo arrays were validated field by field in the client
(`required()` helpers) and hydrated by hand, which was verbose, easy to
forget for new fields, and mixed parsing with remote-call concerns.

Candidates evaluated:

- **Valinor** (`cuyz/valinor ^2.8`): maps raw data (arrays, JSON) into
  immutable objects based on native type declarations; key renaming via
  attributes, strict by default, actively maintained.
- **Symfony Serializer**: powerful (groups, formats, normalization) but a
  large configuration surface for simple mapping.
- **Handwritten hydrators**: what we had - explicit but boilerplate-heavy.
- **Plain stdClass/array plumbing**: no typing, no validation.

## Decision

We introduce `src/Transfer/` holding immutable transfer objects and use
Valinor to map external data into them:

- `OpenMeteoCurrentTransfer` / `OpenMeteoForecastTransfer` model the
  Open-Meteo response; Open-Meteo's snake_case keys are renamed to typed
  properties with the `#[MapFromKey('...')]` attribute.
- `WeatherTransfer` is the business-facing model that the reader returns and
  the controller serializes; it implements `JsonSerializable`.
- The mapper is built once in the container
  (`(new MapperBuilder())->allowSuperfluousKeys()->mapper()`) - extra keys in
  real API payloads (e.g. `elevation`) are ignored.
- Mapping failures are caught at the remote-call boundary and re-thrown as
  `RuntimeException`, so business code never sees Valinor types.

## Consequences

- Every field crossing a boundary is typed, readonly, and validated by
  Valinor at map time; PHPStan level 9 sees the full structure.
- Adding a field to an API response is one property plus an optional
  `MapFromKey` attribute.
- Internally built objects (like `WeatherTransfer`) are plain constructors -
  no magic.
- Serialized transfer objects live in the cache; changing a transfer's shape
  invalidates cached payloads of the old shape (self-healing on TTL, but a
  deploy may serve one stale cycle).
