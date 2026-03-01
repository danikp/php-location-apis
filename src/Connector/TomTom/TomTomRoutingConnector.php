<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\RoutingConnectorInterface;
use Danikp\LocationApis\DTO\LatLng;
use Danikp\LocationApis\DTO\Routing\RoutingLeg;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Exception\ConnectorError;
use Danikp\LocationApis\Util\Polyline;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class TomTomRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    private const ROUTE_URL = 'https://api.tomtom.com/routing/1/calculateRoute';

    public function __construct(
        private readonly TomTomConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        $locations = implode(':', array_map(
            static fn($wp) => $wp->toLatLngString(),
            $options->waypoints,
        ));

        $url = self::ROUTE_URL . "/{$locations}/json";

        $queryParams = [
            'key' => $this->config->apiKey,
            'travelMode' => $this->mapTravelMode($options->travelMode),
            'routeType' => 'fastest',
        ];

        if ($options->optimize && count($options->waypoints) > 2) {
            $queryParams['computeBestOrder'] = 'true';
        }

        if ($options->departureTime !== null) {
            $queryParams['departAt'] = $options->departureTime->format('c');
        }

        $avoids = [];
        if ($options->avoidTolls) {
            $avoids[] = 'tollRoads';
        }
        if ($options->avoidFerries) {
            $avoids[] = 'ferries';
        }
        if ($options->avoidHighways) {
            $avoids[] = 'motorways';
        }
        if ($avoids !== []) {
            $queryParams['avoid'] = implode(',', $avoids);
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $route = $data['routes'][0] ?? null;
        if ($route === null) {
            throw new ConnectorError('No routes returned', 404);
        }

        $legs = array_values(array_map(
            static fn(array $leg): RoutingLeg => new RoutingLeg(
                distanceMeters: (float) $leg['summary']['lengthInMeters'],
                durationSeconds: (float) $leg['summary']['travelTimeInSeconds'],
            ),
            $route['legs'],
        ));

        $allPoints = [];
        foreach ($route['legs'] as $leg) {
            foreach ($leg['points'] as $p) {
                $allPoints[] = new LatLng($p['latitude'], $p['longitude']);
            }
        }
        $polyline = Polyline::encode($allPoints);

        $waypointOrder = null;
        if ($options->optimize && isset($data['optimizedWaypoints'])) {
            $optimized = $data['optimizedWaypoints'];
            usort($optimized, static fn(array $a, array $b): int => $a['optimizedIndex'] <=> $b['optimizedIndex']);
            $waypointOrder = array_values(array_map(static fn(array $wp): int => $wp['providedIndex'], $optimized));
        }

        return new RoutingResult(
            legs: $legs,
            totalDistanceMeters: (float) $route['summary']['lengthInMeters'],
            totalDurationSeconds: (float) $route['summary']['travelTimeInSeconds'],
            polyline: $polyline,
            waypointOrder: $waypointOrder,
            raw: $data,
        );
    }

    private function mapTravelMode(TravelMode $mode): string
    {
        return match ($mode) {
            TravelMode::Walking => 'pedestrian',
            TravelMode::Cycling => 'bicycle',
            TravelMode::Driving => 'car',
        };
    }
}
