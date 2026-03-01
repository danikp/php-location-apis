<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\RoutingConnectorInterface;
use Danikp\LocationApis\DTO\Routing\RoutingLeg;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Exception\ConnectorError;
use Danikp\LocationApis\Util\Coordinate;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class MapboxRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    private const DIRECTIONS_URL = 'https://api.mapbox.com/directions/v5/mapbox';
    private const OPTIMIZED_TRIPS_URL = 'https://api.mapbox.com/optimized-trips/v1/mapbox';

    public function __construct(
        private readonly MapboxConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        $profile = $this->mapProfile($options->travelMode);
        $coords = Coordinate::joinLngLat($options->waypoints, ';');

        $useOptimized = $options->optimize && count($options->waypoints) > 2;
        $baseUrl = $useOptimized ? self::OPTIMIZED_TRIPS_URL : self::DIRECTIONS_URL;
        $url = "{$baseUrl}/{$profile}/{$coords}";

        $queryParams = [
            'access_token' => $this->config->accessToken,
            'overview' => 'full',
            'geometries' => 'polyline',
        ];

        if ($useOptimized) {
            $roundTrip = $options->isRoundTrip;
            if ($roundTrip) {
                $queryParams['roundtrip'] = 'true';
                $queryParams['source'] = $options->optimizeFixedOrigin ? 'first' : 'any';
                $queryParams['destination'] = $options->optimizeFixedDestination ? 'last' : 'any';
            } else {
                $queryParams['roundtrip'] = 'false';
                $queryParams['source'] = 'first';
                $queryParams['destination'] = 'last';
            }
        }

        $excludes = [];
        if ($options->avoidTolls) {
            $excludes[] = 'toll';
        }
        if ($options->avoidFerries) {
            $excludes[] = 'ferry';
        }
        if ($options->avoidHighways) {
            $excludes[] = 'motorway';
        }
        if ($excludes !== []) {
            $queryParams['exclude'] = implode(',', $excludes);
        }

        if ($options->departureTime !== null) {
            $queryParams['depart_at'] = $options->departureTime->format('c');
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        if (($data['code'] ?? '') !== 'Ok' || !isset($data['routes'][0])) {
            throw new ConnectorError('Mapbox returned code: ' . ($data['code'] ?? 'unknown'), 400);
        }

        $route = $data['routes'][0];
        $legs = array_values(array_map(
            static fn(array $leg): RoutingLeg => new RoutingLeg(
                distanceMeters: (float) $leg['distance'],
                durationSeconds: (float) $leg['duration'],
            ),
            $route['legs'],
        ));

        $waypointOrder = null;
        if ($useOptimized && isset($data['waypoints'])) {
            $wps = array_slice($data['waypoints'], 1, -1);
            $waypointOrder = array_values(array_map(
                static fn(array $wp): int => ($wp['waypoint_index'] ?? 0) - 1,
                $wps,
            ));
        }

        return new RoutingResult(
            legs: $legs,
            totalDistanceMeters: (float) $route['distance'],
            totalDurationSeconds: (float) $route['duration'],
            polyline: $route['geometry'],
            waypointOrder: $waypointOrder,
            raw: $data,
        );
    }

    private function mapProfile(TravelMode $mode): string
    {
        return match ($mode) {
            TravelMode::Walking => 'walking',
            TravelMode::Cycling => 'cycling',
            TravelMode::Driving => 'driving',
        };
    }
}
