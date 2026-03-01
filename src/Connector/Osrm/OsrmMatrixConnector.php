<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Osrm;

use Danikp\LocationApis\Config\OsrmConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixCell;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Exception\ConnectorError;
use Danikp\LocationApis\Util\Coordinate;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class OsrmMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    public function __construct(
        private readonly OsrmConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        $profile = $this->mapProfile($options->travelMode);
        $allCoords = array_merge($options->origins, $options->destinations);
        $coords = Coordinate::joinLngLat($allCoords, ';');

        $originIndices = implode(';', range(0, count($options->origins) - 1));
        $destinationIndices = implode(';', range(count($options->origins), count($allCoords) - 1));

        $url = "{$this->config->baseUrl}/table/v1/{$profile}/{$coords}";

        $queryParams = [
            'sources' => $originIndices,
            'destinations' => $destinationIndices,
            'annotations' => 'duration,distance',
        ];

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        if (($data['code'] ?? '') !== 'Ok') {
            throw new ConnectorError('OSRM returned code: ' . ($data['code'] ?? 'unknown'), 400);
        }

        $cells = [];
        for ($oi = 0; $oi < count($options->origins); $oi++) {
            for ($di = 0; $di < count($options->destinations); $di++) {
                $cells[] = new MatrixCell(
                    originIndex: $oi,
                    destinationIndex: $di,
                    durationSeconds: (float) ($data['durations'][$oi][$di] ?? 0),
                    distanceMeters: (float) ($data['distances'][$oi][$di] ?? 0),
                );
            }
        }

        return new MatrixResult(cells: $cells, raw: $data);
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
