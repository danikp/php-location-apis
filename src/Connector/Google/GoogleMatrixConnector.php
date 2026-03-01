<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Google;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixCell;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Enum\TravelMode;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class GoogleMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    private const MATRIX_URL = 'https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix';

    public function __construct(
        private readonly GoogleConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        $origins = array_map(
            static fn($o) => ['waypoint' => ['location' => ['latLng' => ['latitude' => $o->lat, 'longitude' => $o->lng]]]],
            $options->origins,
        );

        $destinations = array_map(
            static fn($d) => ['waypoint' => ['location' => ['latLng' => ['latitude' => $d->lat, 'longitude' => $d->lng]]]],
            $options->destinations,
        );

        $body = [
            'origins' => $origins,
            'destinations' => $destinations,
            'travelMode' => $this->mapTravelMode($options->travelMode),
        ];

        if ($options->avoidTolls) {
            $body['routeModifiers'] = ['avoidTolls' => true];
        }

        if ($options->passthrough?->body !== null) {
            $body = array_merge($body, $options->passthrough->body);
        }

        $headers = [
            'X-Goog-Api-Key' => $this->config->apiKey,
            'X-Goog-FieldMask' => 'originIndex,destinationIndex,distanceMeters,duration,staticDuration,condition',
        ];

        if ($options->passthrough?->headers !== null) {
            $headers = array_merge($headers, $options->passthrough->headers);
        }

        $data = $this->sendPostJson(self::MATRIX_URL, $body, [], $headers);

        $cells = array_values(array_map(
            static fn(array $el): MatrixCell => new MatrixCell(
                originIndex: (int) $el['originIndex'],
                destinationIndex: (int) $el['destinationIndex'],
                distanceMeters: (float) ($el['distanceMeters'] ?? 0),
                durationSeconds: (float) self::parseDuration($el['duration'] ?? $el['staticDuration'] ?? '0s'),
            ),
            $data,
        ));

        return new MatrixResult(cells: $cells, raw: $data);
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
