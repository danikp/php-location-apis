<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\IsochroneConnectorInterface;
use Danikp\LocationApis\DTO\Isochrone\IsochroneContour;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\Isochrone\IsochroneResult;
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\TravelMode;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class TomTomIsochroneConnector extends BaseConnector implements IsochroneConnectorInterface
{
    private const REACHABLE_RANGE_URL = 'https://api.tomtom.com/routing/1/calculateReachableRange';

    public function __construct(
        private readonly TomTomConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function isochrone(IsochroneOptions $options): IsochroneResult
    {
        $url = self::REACHABLE_RANGE_URL . "/{$options->center->lat},{$options->center->lng}/json";

        $contours = [];
        $rawResponses = [];

        // TomTom supports one budget per call, so we make sequential requests
        foreach ($options->values as $value) {
            $queryParams = [
                'key' => $this->config->apiKey,
                'travelMode' => $this->mapTravelMode($options->travelMode),
            ];

            if ($options->type === IsochroneType::Time) {
                $queryParams['timeBudgetInSec'] = (string) $value;
            } else {
                $queryParams['distanceBudgetInMeters'] = (string) $value;
            }

            ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

            $data = $this->sendGet($url, $queryParams, $headers);
            $rawResponses[] = $data;

            $boundary = $data['reachableRange']['boundary'] ?? [];
            $coordinates = array_map(
                static fn(array $p): array => [$p['longitude'], $p['latitude']],
                $boundary,
            );

            // Close the ring
            if ($coordinates !== [] && isset($boundary[0])) {
                $coordinates[] = [$boundary[0]['longitude'], $boundary[0]['latitude']];
            }

            $contours[] = new IsochroneContour(
                value: $value,
                geometry: [
                    'type' => 'Polygon',
                    'coordinates' => [$coordinates],
                ],
            );
        }

        return new IsochroneResult(contours: $contours, raw: $rawResponses);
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
