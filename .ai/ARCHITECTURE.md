# Architecture

## Overview

php-location-apis provides a unified PHP facade over multiple location API providers for routing, matrix, geocoding, and isochrone operations. Each provider has dedicated connector classes that normalize vendor-specific APIs into consistent DTOs. HTTP communication uses PSR-18/PSR-17 interfaces with auto-discovery.

## Package Structure

```
src/
├── Config/               # Provider config DTOs
├── Connector/
│   ├── BaseConnector.php # Abstract HTTP base
│   ├── Google/           # 3 connectors (no isochrone)
│   ├── Mapbox/           # 4 connectors
│   ├── Here/             # 4 connectors
│   ├── Esri/             # 4 connectors
│   ├── Osrm/             # 2 connectors (routing + matrix only)
│   └── TomTom/           # 4 connectors
├── Contract/             # Operation interfaces
├── DTO/                  # Input/output data objects
├── Enum/                 # Backed string enums
├── Exception/            # ConnectorError
├── Facade/               # Provider-dispatching facades
└── Util/                 # Coordinate + Polyline helpers
```

## Contracts

All connectors implement interfaces from `src/Contract/`:

- `GeocodingConnectorInterface` — `geocode(GeocodeOptions): GeocodeResult`, `reverseGeocode(ReverseGeocodeOptions): ReverseGeocodeResult`, `autocomplete(AutocompleteOptions): AutocompleteResult`
- `RoutingConnectorInterface` — `route(RoutingOptions): RoutingResult`
- `MatrixConnectorInterface` — `matrix(MatrixOptions): MatrixResult`
- `IsochroneConnectorInterface` — `isochrone(IsochroneOptions): IsochroneResult`

## Provider ID Enum

`LocationProviderId` backed string enum in `src/Enum/LocationProviderId.php`:

- `Google = 'google'`
- `Mapbox = 'mapbox'`
- `Here = 'here'`
- `Esri = 'esri'`
- `Osrm = 'osrm'`
- `TomTom = 'tomtom'`

Only contains IDs for implemented providers. When adding/removing a provider, update this enum.

## Facade Pattern

Each facade (`Geocoding`, `Routing`, `Matrix`, `Isochrone`) in `src/Facade/`:

1. Accepts `LocationProviderId` + provider-specific config in constructor
2. Validates the provider supports the operation
3. Instantiates the matching connector
4. Delegates all interface methods to the connector

The facade constructor uses `assert()` to narrow config types and throws `InvalidArgumentException` for unsupported providers.

## BaseConnector

`src/Connector/BaseConnector.php` — abstract class providing:

1. **PSR auto-discovery** — constructor accepts optional `ClientInterface`, `RequestFactoryInterface`, `StreamFactoryInterface` (falls back to `php-http/discovery`)
2. **HTTP methods** — `sendGet()`, `sendPostJson()`, `sendPostForm()` that handle query params, headers, body encoding, and JSON response decoding
3. **Passthrough merge** — `applyPassthrough()` merges user-supplied query/headers from `Passthrough` DTO
4. **Error handling** — `decodeResponse()` throws `ConnectorError` on HTTP 4xx/5xx with extracted provider error details

## HTTP Patterns

### Google

| Operation | API | Auth | Method |
|-----------|-----|------|--------|
| Routing   | `POST routes.googleapis.com/directions/v2:computeRoutes` | `X-Goog-Api-Key` header | JSON body |
| Matrix    | `POST routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix` | `X-Goog-Api-Key` header | JSON body |
| Geocoding | `GET maps.googleapis.com/maps/api/geocode/json` | `key` query param | — |

Google Routes API uses `X-Goog-FieldMask` header to select response fields. Durations return as strings like `"123s"`.

### Mapbox

| Operation | API | Auth |
|-----------|-----|------|
| Routing   | `GET api.mapbox.com/directions/v5/mapbox/{profile}/{coords}` | `access_token` query |
| Matrix    | `GET api.mapbox.com/directions-matrix/v1/mapbox/{profile}/{coords}` | `access_token` query |
| Geocoding | `GET api.mapbox.com/search/geocode/v6/forward` | `access_token` query |
| Isochrone | `GET api.mapbox.com/isochrone/v1/mapbox/{profile}/{lng},{lat}` | `access_token` query |

Mapbox uses optimized trips API (`/optimized-trips/v1/`) for route optimization.

### HERE

| Operation | API | Auth |
|-----------|-----|------|
| Routing   | `GET router.hereapi.com/v8/routes` | `apiKey` query |
| Matrix    | `POST matrix.router.hereapi.com/v8/matrix` | `apiKey` query |
| Geocoding | `GET geocode.search.hereapi.com/v1/geocode` | `apiKey` query |
| Isochrone | `GET isoline.router.hereapi.com/v8/isolines` | `apiKey` query |

HERE uses flex-polyline encoding (decoded via `Polyline::decodeFlexPolyline()`).

### Esri

| Operation | API | Auth |
|-----------|-----|------|
| Routing   | `POST route-api.arcgis.com/arcgis/rest/services/.../solve` | `token` param |
| Matrix    | `POST route-api.arcgis.com/.../GenerateOriginDestinationCostMatrix/submitJob` | `token` param |
| Geocoding | `GET geocode-api.arcgis.com/arcgis/rest/services/.../findAddressCandidates` | `token` param |
| Isochrone | `POST route-api.arcgis.com/.../ServiceAreas/solveServiceArea` | `token` param |

Esri returns JSON with `f=json` parameter. Paths use custom compressed format.

### OSRM

| Operation | API | Auth |
|-----------|-----|------|
| Routing   | `GET {baseUrl}/route/v1/driving/{coords}` | None (self-hosted) |
| Matrix    | `GET {baseUrl}/table/v1/driving/{coords}` | None (self-hosted) |

OSRM is self-hosted — config takes `baseUrl`. Only supports `driving` profile. Returns polyline geometry natively.

### TomTom

| Operation | API | Auth |
|-----------|-----|------|
| Routing   | `POST api.tomtom.com/routing/1/calculateRoute/{coords}/json` | `key` query |
| Matrix    | `POST api.tomtom.com/routing/1/matrix/json` | `key` query |
| Geocoding | `GET api.tomtom.com/search/2/geocode/{query}.json` | `key` query |
| Isochrone | `POST api.tomtom.com/routing/1/calculateReachableRange/{point}/json` | `key` query |

## Normalization

All provider responses are normalized to consistent DTOs:

- **Distances:** meters (float)
- **Durations:** seconds (float)
- **Polylines:** Google precision-5 encoded strings
- **Coordinates:** `LatLng` objects
- **Raw data:** preserved in `$raw` property on result DTOs

HERE's flex-polyline and Esri's compressed paths are decoded and re-encoded as Google precision-5 polylines.

## Flexible Input (Options DTOs)

User-facing Options DTOs accept flexible inputs:

- **Coordinates:** `LatLng` object, `[lat, lng]` positional array, or `['lat' => x, 'lng' => y]` associative array
- **Enums:** enum instance or backing string value (e.g., `TravelMode::Driving` or `'driving'`)

Normalization happens in constructors via `LatLng::from()`, `LatLng::fromList()`, and `Enum::from()`.

## Error Handling

All API errors are wrapped in `ConnectorError` (extends `RuntimeException`) with:
- `statusCode` — HTTP status code
- `providerCode` — provider-specific error code (string, nullable)
- `providerMessage` — provider error message (string, nullable)

## Utility Classes

### Coordinate (`src/Util/Coordinate.php`)

- `joinLngLat(list<LatLng>, string $separator): string` — joins as `lng,lat` pairs (Mapbox/OSRM format)
- `joinLatLng(list<LatLng>, string $separator): string` — joins as `lat,lng` pairs

### Polyline (`src/Util/Polyline.php`)

- `encode(list<LatLng>): string` — Google precision-5 polyline encoding
- `decode(string): list<LatLng>` — Google precision-5 decoding
- `decodeFlexPolyline(string): list<LatLng>` — HERE flex-polyline decoding
- `encodeEsriPaths(array): string` — convert Esri compressed paths to polyline
