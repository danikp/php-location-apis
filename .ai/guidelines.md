# Project Guidelines

## Overview

php-location-apis — unified PHP facade over multiple location API providers (Google, Mapbox, HERE, Esri, OSRM, TomTom) for routing, matrix, geocoding, and isochrone operations. Uses PSR-18 HTTP client and PSR-17 factories with auto-discovery via `php-http/discovery`. No vendor SDKs — only PSR interfaces at runtime.

## Commands

- `vendor/bin/phpunit` — run all tests
- `vendor/bin/phpstan analyse` — static analysis (level 8)
- `vendor/bin/php-cs-fixer fix --dry-run --diff` — check code style
- `vendor/bin/php-cs-fixer fix` — auto-fix code style
- `composer install` — install dependencies

## Repository Structure

```
src/
├── Config/               # Provider config DTOs (GoogleConfig, MapboxConfig, etc.)
├── Connector/
│   ├── BaseConnector.php # Abstract base with sendGet/sendPostJson/sendPostForm + passthrough
│   ├── Google/           # GoogleGeocodingConnector, GoogleRoutingConnector, GoogleMatrixConnector
│   ├── Mapbox/           # Mapbox{Geocoding,Routing,Matrix,Isochrone}Connector
│   ├── Here/             # Here{Geocoding,Routing,Matrix,Isochrone}Connector
│   ├── Esri/             # Esri{Geocoding,Routing,Matrix,Isochrone}Connector
│   ├── Osrm/             # Osrm{Routing,Matrix}Connector
│   └── TomTom/           # TomTom{Geocoding,Routing,Matrix,Isochrone}Connector
├── Contract/             # Interfaces: RoutingConnectorInterface, MatrixConnectorInterface, etc.
├── DTO/
│   ├── LatLng.php        # Core coordinate DTO with from()/fromList() factories
│   ├── Passthrough.php   # Provider-specific body/headers/query passthrough
│   ├── Geocoding/        # GeocodeOptions/Result, ReverseGeocodeOptions/Result, AutocompleteOptions/Result
│   ├── Routing/          # RoutingOptions/Result/Leg
│   ├── Matrix/           # MatrixOptions/Result/Cell
│   └── Isochrone/        # IsochroneOptions/Result/Contour
├── Enum/                 # LocationProviderId, TravelMode, IsochroneType
├── Exception/            # ConnectorError
├── Facade/               # Geocoding, Routing, Matrix, Isochrone (provider-dispatching facades)
└── Util/                 # Coordinate (join helpers), Polyline (encode/decode)

tests/Unit/
├── Connector/            # Per-provider connector tests (21 files)
│   ├── Esri/
│   ├── Google/
│   ├── Here/
│   ├── Mapbox/
│   ├── Osrm/
│   └── TomTom/
├── Facade/               # Facade delegation tests (4 files)
├── DTO/                  # LatLngTest
└── Util/                 # CoordinateTest, PolylineTest
```

## Architecture

### Provider Strategy

Facades accept `LocationProviderId` + provider config, then delegate to the matching connector:

```php
$routing = new Routing(LocationProviderId::Google, new GoogleConfig(apiKey: '...'));
$result = $routing->route(new RoutingOptions(waypoints: [[32.08, 34.78], [32.11, 34.85]]));
```

### Contracts

- `GeocodingConnectorInterface` — `geocode()`, `reverseGeocode()`, `autocomplete()`
- `RoutingConnectorInterface` — `route()`
- `MatrixConnectorInterface` — `matrix()`
- `IsochroneConnectorInterface` — `isochrone()`

### Provider Support Matrix

| Provider | Geocoding | Routing | Matrix | Isochrone |
|----------|-----------|---------|--------|-----------|
| Google   | Yes       | Yes     | Yes    | —         |
| Mapbox   | Yes       | Yes     | Yes    | Yes       |
| HERE     | Yes       | Yes     | Yes    | Yes       |
| Esri     | Yes       | Yes     | Yes    | Yes       |
| OSRM     | —         | Yes     | Yes    | —         |
| TomTom   | Yes       | Yes     | Yes    | Yes       |

### BaseConnector

Abstract class providing HTTP utilities with PSR-18/PSR-17:
- `sendGet()`, `sendPostJson()`, `sendPostForm()` — all return decoded `array<string, mixed>`
- `applyPassthrough()` — merges optional query/headers from `Passthrough` DTO
- `decodeResponse()` — handles HTTP errors as `ConnectorError`, JSON-decodes success bodies

### Normalization

All results are normalized:
- Distances: meters (`float`)
- Durations: seconds (`float`)
- Polylines: Google precision-5 encoded polyline strings
- Coordinates: `LatLng` objects (lat/lng floats)

### Flexible Input

User-facing Options DTOs accept:
- Coordinates as `LatLng` objects, `[lat, lng]` arrays, or `['lat' => x, 'lng' => y]` arrays
- Enums as enum instances or backing string values (`'driving'`, `'time'`, etc.)

## Conventions

### PHP

- PHP 8.2+ with `declare(strict_types=1)` on every file
- PHPStan level 8 — no errors
- PER-CS coding standard via PHP-CS-Fixer

### Naming

- Connectors: `{Provider}{Operation}Connector` (e.g., `GoogleRoutingConnector`)
- Facades: singular operation name (e.g., `Routing`, `Geocoding`)
- DTOs: suffixed with `Options`/`Result`/`Leg`/`Cell`/`Contour`/`Candidate`/`Prediction`
- Configs: `{Provider}Config` (e.g., `GoogleConfig`, `OsrmConfig`)
- Enums: `LocationProviderId`, `TravelMode`, `IsochroneType`
- Interfaces: `{Operation}ConnectorInterface`
- Files: `PascalCase.php` following PSR-4

### Classes

- DTOs and configs use `final readonly class` with constructor promotion
- Connectors use `final class` extending `BaseConnector`
- Facades use `final class` implementing the relevant contract interface

### Error Handling

- All API failures throw `ConnectorError` with `statusCode`, `providerCode`, `providerMessage`
- Extends `RuntimeException`

### Testing

- PHPUnit 11 with `#[Test]` attributes
- Tests in `tests/Unit/` mirroring `src/` structure
- Mock PSR-18 `ClientInterface` with `GuzzleHttp\Psr7\Response` fixtures
- No real API calls

### Dependencies

- Runtime: `psr/http-client` + `psr/http-factory` + `php-http/discovery`
- Dev: PHPUnit, PHPStan, PHP-CS-Fixer, Guzzle (for test mocks)
- No vendor SDKs
