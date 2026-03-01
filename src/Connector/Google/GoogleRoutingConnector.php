<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Google;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\RoutingConnectorInterface;
use Danikp\LocationApis\DTO\Routing\RoutingLeg;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;
use Danikp\LocationApis\Enum\TravelMode;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class GoogleRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    private const ROUTES_URL = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    public function __construct(
        private readonly GoogleConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        $first = $options->waypoints[0];
        $last = $options->waypoints[count($options->waypoints) - 1];

        $origin = ['location' => ['latLng' => ['latitude' => $first->lat, 'longitude' => $first->lng]]];
        $destination = ['location' => ['latLng' => ['latitude' => $last->lat, 'longitude' => $last->lng]]];

        $intermediates = [];
        for ($i = 1; $i < count($options->waypoints) - 1; $i++) {
            $wp = $options->waypoints[$i];
            $intermediates[] = ['location' => ['latLng' => ['latitude' => $wp->lat, 'longitude' => $wp->lng]]];
        }

        $body = [
            'origin' => $origin,
            'destination' => $destination,
            'travelMode' => $this->mapTravelMode($options->travelMode),
            'routingPreference' => $options->departureTime !== null ? 'TRAFFIC_AWARE' : 'TRAFFIC_UNAWARE',
            'polylineEncoding' => 'ENCODED_POLYLINE',
        ];

        if ($intermediates !== []) {
            $body['intermediates'] = $intermediates;
        }

        if ($options->optimize && $intermediates !== []) {
            $body['optimizeWaypointOrder'] = true;
        }

        if ($options->departureTime !== null) {
            $body['departureTime'] = $options->departureTime->format('c');
        }

        if ($options->avoidTolls || $options->avoidFerries || $options->avoidHighways) {
            $body['routeModifiers'] = [
                'avoidTolls' => $options->avoidTolls,
                'avoidFerries' => $options->avoidFerries,
                'avoidHighways' => $options->avoidHighways,
            ];
        }

        $fieldMask = [
            'routes.legs.distanceMeters',
            'routes.legs.duration',
            'routes.legs.staticDuration',
            'routes.distanceMeters',
            'routes.duration',
            'routes.staticDuration',
            'routes.polyline.encodedPolyline',
        ];

        if ($options->optimize) {
            $fieldMask[] = 'routes.optimizedIntermediateWaypointIndex';
        }

        if ($options->passthrough?->body !== null) {
            $body = array_merge($body, $options->passthrough->body);
        }

        $headers = [
            'X-Goog-Api-Key' => $this->config->apiKey,
            'X-Goog-FieldMask' => implode(',', $fieldMask),
        ];

        if ($options->passthrough?->headers !== null) {
            $headers = array_merge($headers, $options->passthrough->headers);
        }

        $data = $this->sendPostJson(self::ROUTES_URL, $body, [], $headers);

        $route = $data['routes'][0] ?? null;
        if ($route === null) {
            throw new \Danikp\LocationApis\Exception\ConnectorError('No routes returned', 404);
        }

        $legs = array_values(array_map(
            static fn(array $leg): RoutingLeg => new RoutingLeg(
                distanceMeters: (float) $leg['distanceMeters'],
                durationSeconds: (float) self::parseDuration($leg['duration'] ?? '0s'),
            ),
            $route['legs'],
        ));

        return new RoutingResult(
            legs: $legs,
            totalDistanceMeters: (float) $route['distanceMeters'],
            totalDurationSeconds: (float) self::parseDuration($route['duration'] ?? '0s'),
            polyline: $route['polyline']['encodedPolyline'],
            waypointOrder: $route['optimizedIntermediateWaypointIndex'] ?? null,
            raw: $data,
        );
    }

    private function mapTravelMode(TravelMode $mode): string
    {
        return match ($mode) {
            TravelMode::Walking => 'WALK',
            TravelMode::Cycling => 'BICYCLE',
            TravelMode::Driving => 'DRIVE',
        };
    }

    private static function parseDuration(string $duration): int
    {
        return (int) str_replace('s', '', $duration);
    }
}
