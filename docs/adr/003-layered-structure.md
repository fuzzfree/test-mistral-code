# 003. Layered folder structure and boundaries

Date: 2026-12-06

## Status

Accepted (supersedes the closure-based routing in
[ADR 001](001-simple-slim-routes.md))

## Context

ADR 001 deliberately kept everything in `public/index.php` as Slim route
closures. With caching, remote calls, and DTO mapping in place, the front
controller had grown to wire dependencies by hand, and responsibilities were
mixed: routing, cache orchestration, API access, and JSON handling all lived
in one file or in flat namespaces (`src/Http/`, `src/Weather/`).

The app must be ready to grow: more endpoints, more remote services, and
eventually internal storage beyond the file cache (the README now requires
db/redis-capable persistence).

## Decision

The codebase is organized in five layers, each owning a single responsibility:

- **`src/Controller/`** — HTTP entry points. Thin: read the request, call the
  Business layer, serialize a transfer object into the response. No business
  logic.
- **`src/Business/`** — application logic: readers, writers, processors,
  models. Orchestrates Persistence and RemoteCall, never touches HTTP or
  storage details directly.
- **`src/Transfer/`** — transfer objects that cross layer boundaries (see
  [ADR 005](005-transfer-objects.md)).
- **`src/Persistence/`** — access to internal storage (file cache today,
  db/redis tomorrow). Implements generic contracts (PSR-16), knows nothing
  about weather.
- **`src/RemoteCall/`** — integrations with remote services (Open-Meteo,
  HTTP fetcher). Maps raw responses into transfer objects.

Dependency rule: `Controller → Business → {Persistence, RemoteCall}`. Layers
never reach past their direct neighbors (no Controller → RemoteCall, no
Business importing Slim types). All communication between layers happens
through transfer objects.

## Consequences

- Adding a new endpoint means adding a controller action and a business
  reader/writer; no changes to existing layers.
- Infrastructure (cache, HTTP clients) is replaceable behind stable
  interfaces without touching business logic.
- More files and more explicit wiring (see [ADR 004](004-php-di.md)) than the
  flat structure — accepted, as the project is expected to keep growing.
- The dependency rule is enforced by convention and review, not by tooling;
  a deptrac setup could be added later if violations appear.
