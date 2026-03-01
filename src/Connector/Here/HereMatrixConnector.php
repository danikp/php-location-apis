<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixCell;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Enum\TravelMode;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class HereMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    private const MATRIX_URL = 'https://matrix.router.hereapi.com/v8/matrix';

    public function __construct(
        private readonly HereConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        $body = [
            'origins' => array_map(
                static fn($o) => ['lat' => $o->lat, 'lng' => $o->lng],
                $options->origins,
            ),
            'destinations' => array_map(
                static fn($d) => ['lat' => $d->lat, 'lng' => $d->lng],
                $options->destinations,
            ),
            'regionDefinition' => ['type' => 'autoCircle'],
            'matrixAttributes' => ['travelTimes', 'distances'],
        ];

        $profile = $this->mapProfile($options->travelMode);
        if ($profile !== 'car') {
            $body['transportMode'] = $profile;
        }

        if ($options->passthrough?->body !== null) {
            $body = array_merge($body, $options->passthrough->body);
        }

        $headers = [];
        if ($options->passthrough?->headers !== null) {
            $headers = $options->passthrough->headers;
        }

        $queryParams = [
            'apiKey' => $this->config->apiKey,
            'async' => 'false',
        ];

        $data = $this->sendPostJson(self::MATRIX_URL, $body, $queryParams, $headers);

        $numDestinations = $data['matrix']['numDestinations'];
        $travelTimes = $data['matrix']['travelTimes'];
        $distances = $data['matrix']['distances'];

        $cells = [];
        for ($oi = 0; $oi < count($options->origins); $oi++) {
            for ($di = 0; $di < count($options->destinations); $di++) {
                $index = $oi * $numDestinations + $di;
                $cells[] = new MatrixCell(
                    originIndex: $oi,
                    destinationIndex: $di,
                    durationSeconds: (float) ($travelTimes[$index] ?? 0),
                    distanceMeters: (float) ($distances[$index] ?? 0),
                );
            }
        }

        return new MatrixResult(cells: $cells, raw: $data);
    }

    private function mapProfile(TravelMode $mode): string
    {
        return match ($mode) {
            TravelMode::Walking => 'pedestrian',
            TravelMode::Cycling => 'bicycle',
            TravelMode::Driving => 'car',
        };
    }
}
