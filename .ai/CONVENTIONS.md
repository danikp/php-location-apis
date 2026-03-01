# Conventions

## PHP

- PHP 8.2+ minimum (`^8.2` in composer.json)
- `declare(strict_types=1)` on every file
- CI runs on PHP 8.2, 8.3, and 8.4

## Static Analysis

- PHPStan level 8 — must have zero errors
- Config in `phpstan.neon`, cache in `.phpstan.cache/`
- Run: `vendor/bin/phpstan analyse`

## Code Style

- PER-CS coding standard via PHP-CS-Fixer
- Config in `.php-cs-fixer.dist.php`, cache in `.php-cs-fixer.cache`
- Rules: `@PER-CS`, `strict_param`, short array syntax, no unused imports, alphabetically ordered imports, single quotes
- Run: `vendor/bin/php-cs-fixer fix --dry-run --diff` (check) or `vendor/bin/php-cs-fixer fix` (fix)

## Naming

- **Connectors:** `{Provider}{Operation}Connector` (e.g., `GoogleRoutingConnector`, `MapboxIsochroneConnector`)
- **Facades:** singular operation name (`Routing`, `Geocoding`, `Matrix`, `Isochrone`)
- **Configs:** `{Provider}Config` (e.g., `GoogleConfig`, `OsrmConfig`)
- **DTOs — Options:** `{Operation}Options` (e.g., `RoutingOptions`, `GeocodeOptions`)
- **DTOs — Results:** `{Operation}Result` (e.g., `RoutingResult`, `MatrixResult`)
- **DTOs — Sub-objects:** descriptive name (`RoutingLeg`, `MatrixCell`, `IsochroneContour`, `GeocodeCandidate`, `AutocompletePrediction`)
- **Enums:** descriptive name (`LocationProviderId`, `TravelMode`, `IsochroneType`)
- **Interfaces:** `{Operation}ConnectorInterface`
- **Files:** `PascalCase.php` following PSR-4 autoloading

## Classes

- DTOs and configs: `final readonly class` with constructor promotion where no normalization is needed
- When a constructor parameter needs normalization (e.g., `LatLng|array`), use explicit `readonly` property + assignment in constructor body; keep parameters that need no normalization as promoted
- Connectors: `final class` extending `BaseConnector`, implementing the relevant contract interface
- Facades: `final class` implementing the relevant contract interface
- Exception: `ConnectorError extends RuntimeException`

## Imports

- One `use` statement per class, alphabetically ordered
- No group `use` statements
- Fully qualified class references only in `use` — never inline `\Namespace\Class`

## Error Handling

- All API failures throw `ConnectorError` with `statusCode`, `providerCode`, `providerMessage`
- HTTP response decoding in `BaseConnector::decodeResponse()` handles generic error extraction
- Provider-specific error handling (e.g., non-standard success codes) in individual connectors

## Testing

- PHPUnit 11 with `#[Test]` attribute (not `test` prefix)
- Tests in `tests/Unit/` mirroring `src/` directory structure
- Mock `ClientInterface` (PSR-18) with `GuzzleHttp\Psr7\Response` and `GuzzleHttp\Psr7\HttpFactory`
- Use Reflection to inject mock HTTP clients into private connector properties
- No real API calls — all responses are JSON fixtures inline in tests
- Run: `vendor/bin/phpunit`

## Provider ID Enum

- `src/Enum/LocationProviderId.php` must only contain IDs for implemented providers
- When adding a new provider, add its case to the enum and update facades that support it
- When removing a provider, remove its case and clean up all references

## Dependencies

- Runtime: `psr/http-client` + `psr/http-factory` + `php-http/discovery` only
- Dev: `phpunit/phpunit`, `phpstan/phpstan`, `friendsofphp/php-cs-fixer`, `guzzlehttp/guzzle`, `guzzlehttp/psr7`
- No vendor SDKs — all provider communication via raw HTTP
