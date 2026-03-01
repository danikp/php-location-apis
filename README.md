# danikp/location-apis

Unified PHP facade over multiple location API providers for routing, matrix, geocoding, and isochrone operations.

## Requirements

- PHP 8.2+
- A PSR-18 HTTP client (e.g., `guzzlehttp/guzzle`)
- A PSR-17 HTTP factory (e.g., `guzzlehttp/psr7`)

## Installation

```bash
composer require danikp/location-apis
```

You also need a PSR-18 HTTP client. If you don't have one:

```bash
composer require guzzlehttp/guzzle
```

## Usage

### Routing

```php
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\Facade\Routing;

$routing = new Routing(LocationProviderId::Google, new GoogleConfig(apiKey: 'your-key'));
$result = $routing->route(new RoutingOptions(
    waypoints: [new LatLng(32.08, 34.78), new LatLng(32.11, 34.85)],
));

echo $result->totalDistanceMeters; // distance in meters
echo $result->totalDurationSeconds; // duration in seconds
echo $result->polyline; // encoded polyline
```

### Matrix

```php
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\Facade\Matrix;

$matrix = new Matrix(LocationProviderId::Mapbox, new MapboxConfig(accessToken: 'your-token'));
$result = $matrix->matrix(new MatrixOptions(
    origins: [new LatLng(32.08, 34.78)],
    destinations: [new LatLng(32.11, 34.85), new LatLng(31.77, 35.21)],
));

foreach ($result->cells as $cell) {
    echo "{$cell->originIndex} -> {$cell->destinationIndex}: {$cell->distanceMeters}m\n";
}
```

### Geocoding

```php
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\Facade\Geocoding;

$geocoding = new Geocoding(LocationProviderId::Here, new HereConfig(apiKey: 'your-key'));
$result = $geocoding->geocode(new GeocodeOptions(address: 'Tel Aviv'));

foreach ($result->candidates as $candidate) {
    echo "{$candidate->formattedAddress}: {$candidate->location->lat}, {$candidate->location->lng}\n";
}
```

### Isochrone

```php
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\LocationProviderId;
use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\Facade\Isochrone;

$isochrone = new Isochrone(LocationProviderId::TomTom, new TomTomConfig(apiKey: 'your-key'));
$result = $isochrone->isochrone(new IsochroneOptions(
    center: new LatLng(32.08, 34.78),
    type: IsochroneType::Time,
    values: [300, 600], // seconds
));
```

## Supported Providers

| Provider | Routing | Matrix | Geocoding | Isochrone |
|----------|---------|--------|-----------|-----------|
| Google   | Yes     | Yes    | Yes       | -         |
| Mapbox   | Yes     | Yes    | Yes       | Yes       |
| HERE     | Yes     | Yes    | Yes       | Yes       |
| ESRI     | Yes     | Yes    | Yes       | Yes       |
| OSRM     | Yes     | Yes    | -         | -         |
| TomTom   | Yes     | Yes    | Yes       | Yes       |

## Normalization

All providers return normalized results:
- Distances in **meters**
- Durations in **seconds**
- Polylines in **Google precision-5 encoded format**
- Coordinates as **LatLng** objects

## License

MIT
