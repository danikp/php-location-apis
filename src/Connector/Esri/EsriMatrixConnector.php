<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixCell;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Exception\ConnectorError;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class EsriMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    private const MATRIX_URL = 'https://logistics.arcgis.com/arcgis/rest/services/World/OriginDestinationCostMatrix/NAServer/OriginDestinationCostMatrix_World/solveODCostMatrix';
    private const MILES_TO_METERS = 1609.344;
    private const MINUTES_TO_SECONDS = 60;

    public function __construct(
        private readonly EsriConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        $origins = implode(';', array_map(
            static fn($o, $i) => "{$o->lng},{$o->lat}," . ($i + 1),
            $options->origins,
            array_keys($options->origins),
        ));

        $destinations = implode(';', array_map(
            static fn($d, $i) => "{$d->lng},{$d->lat}," . ($i + 1),
            $options->destinations,
            array_keys($options->destinations),
        ));

        $formData = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'origins' => $origins,
            'destinations' => $destinations,
            'outputType' => 'esriNAODOutputStraightLine',
        ];

        if ($options->avoidTolls) {
            $formData['restrictionAttributeNames'] = 'Avoid Toll Roads';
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

        $data = $this->sendPostForm(self::MATRIX_URL, $formData, $headers);

        if (isset($data['error'])) {
            throw new ConnectorError(
                message: $data['error']['message'],
                statusCode: (int) $data['error']['code'],
                providerCode: (string) $data['error']['code'],
                providerMessage: $data['error']['message'],
            );
        }

        $cells = array_values(array_map(
            fn(array $f): MatrixCell => new MatrixCell(
                originIndex: $f['attributes']['OriginOID'] - 1,
                destinationIndex: $f['attributes']['DestinationOID'] - 1,
                distanceMeters: $f['attributes']['Total_Distance'] * self::MILES_TO_METERS,
                durationSeconds: $f['attributes']['Total_Time'] * self::MINUTES_TO_SECONDS,
            ),
            $data['odLines']['features'] ?? [],
        ));

        return new MatrixResult(cells: $cells, raw: $data);
    }
}
