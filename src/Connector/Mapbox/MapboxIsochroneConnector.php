<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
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

final class MapboxIsochroneConnector extends BaseConnector implements IsochroneConnectorInterface
{
    private const ISOCHRONE_URL = 'https://api.mapbox.com/isochrone/v1/mapbox';

    public function __construct(
        private readonly MapboxConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function isochrone(IsochroneOptions $options): IsochroneResult
    {
        $profile = $this->mapProfile($options->travelMode);
        $url = self::ISOCHRONE_URL . "/{$profile}/{$options->center->lng},{$options->center->lat}";

        $queryParams = [
            'access_token' => $this->config->accessToken,
            'polygons' => 'true',
        ];

        if ($options->type === IsochroneType::Time) {
            $queryParams['contours_minutes'] = implode(',', array_map(
                static fn(int|float $v): int => (int) round($v / 60),
                $options->values,
            ));
        } else {
            $queryParams['contours_meters'] = implode(',', $options->values);
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $contours = array_values(array_map(
            static fn(array $f): IsochroneContour => new IsochroneContour(
                value: $f['properties']['contour'],
                geometry: $f['geometry'],
            ),
            $data['features'] ?? [],
        ));

        return new IsochroneResult(contours: $contours, raw: $data);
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
