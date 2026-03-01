<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Osrm;

use Danikp\LocationApis\Config\OsrmConfig;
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

final class OsrmRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    public function __construct(
        private readonly OsrmConfig $config,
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

        $useTrip = $options->optimize && count($options->waypoints) > 2;
        $endpoint = $useTrip ? 'trip' : 'route';
        $url = "{$this->config->baseUrl}/{$endpoint}/v1/{$profile}/{$coords}";

        $queryParams = [
            'overview' => 'full',
            'geometries' => 'polyline',
            'steps' => 'false',
        ];

        if ($options->avoidTolls) {
            $queryParams['exclude'] = 'toll';
        }

        if (!$useTrip) {
            $queryParams['alternatives'] = 'false';
        } else {
            $fixedOrigin = $options->optimizeFixedOrigin;
            $fixedDest = $options->optimizeFixedDestination;
            $roundTrip = $options->isRoundTrip;

            $queryParams['source'] = $fixedOrigin ? 'first' : 'any';
            $queryParams['destination'] = $fixedDest ? 'last' : 'any';
            $queryParams['roundtrip'] = ($roundTrip || (!$fixedOrigin && !$fixedDest)) ? 'true' : 'false';
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        if (($data['code'] ?? '') !== 'Ok' || !isset($data['routes'][0])) {
            throw new ConnectorError('OSRM returned code: ' . ($data['code'] ?? 'unknown'), 400);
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
        if ($useTrip && isset($data['waypoints'])) {
            $wps = array_slice($data['waypoints'], 1, -1);
            $waypointOrder = array_values(array_map(
                static fn(array $wp): int => $wp['waypoint_index'] - 1,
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
            TravelMode::Walking => 'foot',
            TravelMode::Cycling => 'bicycle',
            TravelMode::Driving => 'car',
        };
    }
}
