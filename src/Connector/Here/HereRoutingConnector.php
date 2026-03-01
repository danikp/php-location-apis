<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\RoutingConnectorInterface;
use Danikp\LocationApis\DTO\Routing\RoutingLeg;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Exception\ConnectorError;
use Danikp\LocationApis\Util\Polyline;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class HereRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    private const ROUTER_URL = 'https://router.hereapi.com/v8/routes';
    private const SEQUENCE_URL = 'https://wps.hereapi.com/v8/findsequence2';

    public function __construct(
        private readonly HereConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        if ($options->optimize && count($options->waypoints) > 2) {
            return $this->routeOptimized($options);
        }

        return $this->routeDirect($options);
    }

    private function routeDirect(RoutingOptions $options): RoutingResult
    {
        $first = $options->waypoints[0];
        $last = $options->waypoints[count($options->waypoints) - 1];
        $transportMode = $this->mapTransportMode($options->travelMode);

        $queryParams = [
            'apiKey' => $this->config->apiKey,
            'transportMode' => $transportMode,
            'return' => 'polyline,summary',
            'origin' => $first->toLatLngString(),
            'destination' => $last->toLatLngString(),
        ];

        if ($options->departureTime !== null) {
            $queryParams['departureTime'] = $options->departureTime->format('c');
        }

        $avoids = [];
        if ($options->avoidTolls) {
            $avoids[] = 'tollRoad';
        }
        if ($options->avoidFerries) {
            $avoids[] = 'ferry';
        }
        if ($options->avoidHighways) {
            $avoids[] = 'controlledAccessHighway';
        }
        if ($avoids !== []) {
            $queryParams['avoid[features]'] = implode(',', $avoids);
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        // Add via waypoints as separate params — build URL manually
        $intermediates = array_slice($options->waypoints, 1, -1);
        $url = self::ROUTER_URL . '?' . http_build_query($queryParams);
        foreach ($intermediates as $wp) {
            $url .= '&via=' . urlencode($wp->toLatLngString() . '!passThrough=false');
        }

        $data = $this->sendGet($url, [], $headers);

        $route = $data['routes'][0] ?? null;
        if ($route === null) {
            throw new ConnectorError('No routes returned', 404);
        }

        $allCoords = [];
        $legs = [];
        foreach ($route['sections'] as $section) {
            $sectionCoords = Polyline::decodeFlexPolyline($section['polyline']);
            array_push($allCoords, ...$sectionCoords);
            $legs[] = new RoutingLeg(
                distanceMeters: (float) $section['summary']['length'],
                durationSeconds: (float) $section['summary']['duration'],
            );
        }

        $totalDistance = array_sum(array_map(static fn(RoutingLeg $l): float => $l->distanceMeters, $legs));
        $totalDuration = array_sum(array_map(static fn(RoutingLeg $l): float => $l->durationSeconds, $legs));

        return new RoutingResult(
            legs: $legs,
            totalDistanceMeters: $totalDistance,
            totalDurationSeconds: $totalDuration,
            polyline: Polyline::encode($allCoords),
            raw: $data,
        );
    }

    private function routeOptimized(RoutingOptions $options): RoutingResult
    {
        $first = $options->waypoints[0];
        $last = $options->waypoints[count($options->waypoints) - 1];
        $intermediates = array_slice($options->waypoints, 1, -1);

        $queryParams = [
            'apiKey' => $this->config->apiKey,
            'start' => $first->toLatLngString(),
            'end' => $last->toLatLngString(),
            'mode' => $this->mapTransportMode($options->travelMode),
        ];

        $url = self::SEQUENCE_URL . '?' . http_build_query($queryParams);
        foreach ($intermediates as $i => $wp) {
            $url .= '&destination' . ($i + 1) . '=' . urlencode($wp->toLatLngString());
        }

        $seqData = $this->sendGet($url);

        $seqResult = $seqData['results'][0] ?? null;
        if ($seqResult === null) {
            throw new ConnectorError('No sequence returned', 404);
        }

        $orderedWps = array_filter(
            $seqResult['waypoints'],
            static fn(array $wp): bool => !str_starts_with($wp['id'], 'start') && !str_starts_with($wp['id'], 'end'),
        );

        usort($orderedWps, static fn(array $a, array $b): int => $a['sequence'] <=> $b['sequence']);

        $waypointOrder = array_map(
            static fn(array $wp): int => (int) str_replace('destination', '', $wp['id']) - 1,
            $orderedWps,
        );

        $reorderedWaypoints = [$first];
        foreach ($waypointOrder as $idx) {
            $reorderedWaypoints[] = $intermediates[$idx];
        }
        $reorderedWaypoints[] = $last;

        $routeResult = $this->routeDirect(new RoutingOptions(
            waypoints: $reorderedWaypoints,
            optimize: false,
            travelMode: $options->travelMode,
            avoidTolls: $options->avoidTolls,
            avoidFerries: $options->avoidFerries,
            avoidHighways: $options->avoidHighways,
            departureTime: $options->departureTime,
            passthrough: $options->passthrough,
        ));

        return new RoutingResult(
            legs: $routeResult->legs,
            totalDistanceMeters: $routeResult->totalDistanceMeters,
            totalDurationSeconds: $routeResult->totalDurationSeconds,
            polyline: $routeResult->polyline,
            waypointOrder: $waypointOrder,
            raw: $routeResult->raw,
        );
    }

    private function mapTransportMode(TravelMode $mode): string
    {
        return match ($mode) {
            TravelMode::Walking => 'pedestrian',
            TravelMode::Cycling => 'bicycle',
            TravelMode::Driving => 'car',
        };
    }
}
