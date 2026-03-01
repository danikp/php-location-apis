<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\IsochroneConnectorInterface;
use Danikp\LocationApis\DTO\Isochrone\IsochroneContour;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\Isochrone\IsochroneResult;
use Danikp\LocationApis\Enum\IsochroneType;
use Danikp\LocationApis\Enum\TravelMode;
use Danikp\LocationApis\Exception\ConnectorError;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class EsriIsochroneConnector extends BaseConnector implements IsochroneConnectorInterface
{
    private const SERVICE_AREA_URL = 'https://logistics.arcgis.com/arcgis/rest/services/World/ServiceAreas/NAServer/ServiceArea_World/solveServiceArea';

    public function __construct(
        private readonly EsriConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function isochrone(IsochroneOptions $options): IsochroneResult
    {
        $facilities = $options->center->toLngLatString();

        if ($options->type === IsochroneType::Time) {
            $breaks = implode(',', array_map(static fn($v) => $v / 60, $options->values));
        } else {
            $breaks = implode(',', array_map(static fn($v) => $v / 1609.344, $options->values));
        }

        $formData = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'facilities' => $facilities,
            'defaultBreaks' => $breaks,
            'outputPolygons' => 'esriNAOutputPolygonDetailed',
            'returnFacilities' => 'false',
            'travelDirection' => 'esriNATravelDirectionFromFacility',
        ];

        if ($options->travelMode === TravelMode::Walking) {
            $formData['travelMode'] = 'Walking';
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

        $data = $this->sendPostForm(self::SERVICE_AREA_URL, $formData, $headers);

        if (isset($data['error'])) {
            throw new ConnectorError(
                message: $data['error']['message'],
                statusCode: (int) $data['error']['code'],
                providerCode: (string) $data['error']['code'],
                providerMessage: $data['error']['message'],
            );
        }

        $contours = array_values(array_map(
            static fn(array $f): IsochroneContour => new IsochroneContour(
                value: $f['attributes']['ToBreak'],
                geometry: [
                    'type' => 'Polygon',
                    'coordinates' => $f['geometry']['rings'],
                ],
            ),
            $data['saPolygons']['features'] ?? [],
        ));

        return new IsochroneResult(contours: $contours, raw: $data);
    }
}
