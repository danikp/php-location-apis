<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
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

final class EsriRoutingConnector extends BaseConnector implements RoutingConnectorInterface
{
    private const ROUTE_URL = 'https://route-api.arcgis.com/arcgis/rest/services/World/Route/NAServer/Route_World/solve';
    private const MINUTES_TO_SECONDS = 60;

    public function __construct(
        private readonly EsriConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        $stops = implode(';', array_map(
            static fn($wp) => $wp->toLngLatString(),
            $options->waypoints,
        ));

        $formData = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'stops' => $stops,
            'returnDirections' => 'true',
            'returnRoutes' => 'true',
            'directionsOutputType' => 'esriDOTComplete',
            'outputLines' => 'esriNAOutputLineTrueShapeWithMeasure',
        ];

        if ($options->optimize) {
            $formData['findBestSequence'] = 'true';
            $formData['preserveFirstStop'] = 'true';
            $formData['preserveLastStop'] = 'true';
        }

        $travelMode = $this->mapTravelMode($options->travelMode);
        if ($travelMode !== null) {
            $formData['travelMode'] = $travelMode;
        }

        $restrictions = [];
        if ($options->avoidTolls) {
            $restrictions[] = 'Avoid Toll Roads';
        }
        if ($options->avoidFerries) {
            $restrictions[] = 'Avoid Ferries';
        }
        if ($options->avoidHighways) {
            $restrictions[] = 'Avoid Limited Access Freeways';
        }
        if ($restrictions !== []) {
            $formData['restrictionAttributeNames'] = implode(',', $restrictions);
        }

        if ($options->departureTime !== null) {
            $formData['startTime'] = (string) ($options->departureTime->getTimestamp() * 1000);
        }

        if ($options->passthrough?->body !== null) {
            foreach ($options->passthrough->body as $key => $val) {
                $formData[$key] = (string) $val;
            }
        }

        $headers = [];
        if ($options->passthrough?->headers !== null) {
            $headers = $options->passthrough->headers;
        }

        $data = $this->sendPostForm(self::ROUTE_URL, $formData, $headers);

        if (isset($data['error'])) {
            throw new ConnectorError(
                message: $data['error']['message'],
                statusCode: (int) $data['error']['code'],
                providerCode: (string) $data['error']['code'],
                providerMessage: $data['error']['message'],
            );
        }

        $feature = $data['routes']['features'][0] ?? null;
        if ($feature === null) {
            throw new ConnectorError('No route returned', 404);
        }

        $totalDistanceMeters = $feature['attributes']['Total_Kilometers'] * 1000;
        $totalDurationSeconds = $feature['attributes']['Total_TravelTime'] * self::MINUTES_TO_SECONDS;

        if (count($options->waypoints) > 2) {
            $numLegs = count($options->waypoints) - 1;
            $legs = array_fill(0, $numLegs, new RoutingLeg(
                distanceMeters: $totalDistanceMeters / $numLegs,
                durationSeconds: $totalDurationSeconds / $numLegs,
            ));
        } else {
            $legs = [new RoutingLeg(distanceMeters: $totalDistanceMeters, durationSeconds: $totalDurationSeconds)];
        }

        $polyline = Polyline::encodeEsriPaths($feature['geometry']['paths']);

        return new RoutingResult(
            legs: $legs,
            totalDistanceMeters: $totalDistanceMeters,
            totalDurationSeconds: $totalDurationSeconds,
            polyline: $polyline,
            raw: $data,
        );
    }

    private function mapTravelMode(TravelMode $mode): ?string
    {
        return match ($mode) {
            TravelMode::Walking => 'Walking',
            TravelMode::Cycling => null,
            TravelMode::Driving => null,
        };
    }
}
