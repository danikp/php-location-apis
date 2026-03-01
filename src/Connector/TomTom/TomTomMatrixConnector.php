<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixCell;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Enum\TravelMode;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class TomTomMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    private const MATRIX_URL = 'https://api.tomtom.com/routing/matrix/2';

    public function __construct(
        private readonly TomTomConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        $bodyOptions = [
            'travelMode' => $this->mapTravelMode($options->travelMode),
        ];

        if ($options->avoidTolls) {
            $bodyOptions['avoid'] = ['tollRoads'];
        }

        $body = [
            'origins' => array_map(
                static fn($o) => ['point' => ['latitude' => $o->lat, 'longitude' => $o->lng]],
                $options->origins,
            ),
            'destinations' => array_map(
                static fn($d) => ['point' => ['latitude' => $d->lat, 'longitude' => $d->lng]],
                $options->destinations,
            ),
            'options' => $bodyOptions,
        ];

        if ($options->passthrough?->body !== null) {
            $body = array_merge($body, $options->passthrough->body);
        }

        $headers = [];
        if ($options->passthrough?->headers !== null) {
            $headers = $options->passthrough->headers;
        }

        $queryParams = ['key' => $this->config->apiKey];

        $data = $this->sendPostJson(self::MATRIX_URL, $body, $queryParams, $headers);

        $cells = [];
        foreach ($data['data'] ?? [] as $entry) {
            if (isset($entry['routeSummary'])) {
                $cells[] = new MatrixCell(
                    originIndex: (int) $entry['originIndex'],
                    destinationIndex: (int) $entry['destinationIndex'],
                    distanceMeters: (float) $entry['routeSummary']['lengthInMeters'],
                    durationSeconds: (float) $entry['routeSummary']['travelTimeInSeconds'],
                );
            }
        }

        return new MatrixResult(cells: $cells, raw: $data);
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
