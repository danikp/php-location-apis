<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\IsochroneConnectorInterface;
use Danikp\LocationApis\DTO\Isochrone\IsochroneContour;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\Isochrone\IsochroneResult;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Util\Polyline;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class HereIsochroneConnector extends BaseConnector implements IsochroneConnectorInterface
{
    private const ISOLINE_URL = 'https://isoline.router.hereapi.com/v8/isolines';

    public function __construct(
        private readonly HereConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function isochrone(IsochroneOptions $options): IsochroneResult
    {
        $transportMode = $this->mapTransportMode($options->travelMode);

        $queryParams = [
            'apiKey' => $this->config->apiKey,
            'origin' => $options->center->toLatLngString(),
            'range[type]' => $options->type->value,
            'range[values]' => implode(',', $options->values),
            'transportMode' => $transportMode,
        ];

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::ISOLINE_URL, $queryParams, $headers);

        $contours = array_values(array_map(
            static function (array $isoline): IsochroneContour {
                $coords = isset($isoline['polygons'][0])
                    ? Polyline::decodeFlexPolyline($isoline['polygons'][0]['outer'])
                    : [];

                $geometry = [
                    'type' => 'Polygon',
                    'coordinates' => [array_map(
                        static fn($c) => [$c->lng, $c->lat],
                        $coords,
                    )],
                ];

                return new IsochroneContour(
                    value: $isoline['range']['value'],
                    geometry: $geometry,
                );
            },
            $data['isolines'] ?? [],
        ));

        return new IsochroneResult(contours: $contours, raw: $data);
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
