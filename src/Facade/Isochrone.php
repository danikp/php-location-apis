<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Facade;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\Esri\EsriIsochroneConnector;
use Danikp\LocationApis\Connector\Here\HereIsochroneConnector;
use Danikp\LocationApis\Connector\Mapbox\MapboxIsochroneConnector;
use Danikp\LocationApis\Connector\TomTom\TomTomIsochroneConnector;
use Danikp\LocationApis\Contract\IsochroneConnectorInterface;
use Danikp\LocationApis\DTO\Isochrone\IsochroneOptions;
use Danikp\LocationApis\DTO\Isochrone\IsochroneResult;
use Danikp\LocationApis\Enum\LocationProviderId;

final class Isochrone implements IsochroneConnectorInterface
{
    private readonly IsochroneConnectorInterface $connector;

    public function __construct(
        public readonly LocationProviderId $providerId,
        MapboxConfig|HereConfig|EsriConfig|TomTomConfig $config,
    ) {
        if ($providerId === LocationProviderId::Mapbox) {
            assert($config instanceof MapboxConfig);
            $this->connector = new MapboxIsochroneConnector($config);
        } elseif ($providerId === LocationProviderId::Here) {
            assert($config instanceof HereConfig);
            $this->connector = new HereIsochroneConnector($config);
        } elseif ($providerId === LocationProviderId::Esri) {
            assert($config instanceof EsriConfig);
            $this->connector = new EsriIsochroneConnector($config);
        } elseif ($providerId === LocationProviderId::TomTom) {
            assert($config instanceof TomTomConfig);
            $this->connector = new TomTomIsochroneConnector($config);
        } else {
            throw new \InvalidArgumentException("Provider {$providerId->value} does not support isochrone");
        }
    }

    public function isochrone(IsochroneOptions $options): IsochroneResult
    {
        return $this->connector->isochrone($options);
    }
}
