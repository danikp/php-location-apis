<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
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

final class MapboxMatrixConnector extends BaseConnector implements MatrixConnectorInterface
{
    private const MATRIX_URL = 'https://api.mapbox.com/directions-matrix/v1/mapbox';

    public function __construct(
        private readonly MapboxConfig $config,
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

        $url = self::MATRIX_URL . "/{$profile}/{$coords}";

        $queryParams = [
            'access_token' => $this->config->accessToken,
            'sources' => $originIndices,
            'destinations' => $destinationIndices,
            'annotations' => 'duration,distance',
        ];

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        if (($data['code'] ?? '') !== 'Ok') {
            throw new ConnectorError('Mapbox returned code: ' . ($data['code'] ?? 'unknown'), 400);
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
            TravelMode::Walking => 'walking',
            TravelMode::Cycling => 'cycling',
            TravelMode::Driving => 'driving',
        };
    }
}
