<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Facade;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Config\OsrmConfig;
use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\Esri\EsriRoutingConnector;
use Danikp\LocationApis\Connector\Google\GoogleRoutingConnector;
use Danikp\LocationApis\Connector\Here\HereRoutingConnector;
use Danikp\LocationApis\Connector\Mapbox\MapboxRoutingConnector;
use Danikp\LocationApis\Connector\Osrm\OsrmRoutingConnector;
use Danikp\LocationApis\Connector\TomTom\TomTomRoutingConnector;
use Danikp\LocationApis\Contract\RoutingConnectorInterface;
use Danikp\LocationApis\DTO\Routing\RoutingOptions;
use Danikp\LocationApis\DTO\Routing\RoutingResult;
use Danikp\LocationApis\Enum\LocationProviderId;

final class Routing implements RoutingConnectorInterface
{
    private readonly RoutingConnectorInterface $connector;

    public function __construct(
        public readonly LocationProviderId $providerId,
        GoogleConfig|MapboxConfig|HereConfig|EsriConfig|OsrmConfig|TomTomConfig $config,
    ) {
        if ($providerId === LocationProviderId::Google) {
            assert($config instanceof GoogleConfig);
            $this->connector = new GoogleRoutingConnector($config);
        } elseif ($providerId === LocationProviderId::Mapbox) {
            assert($config instanceof MapboxConfig);
            $this->connector = new MapboxRoutingConnector($config);
        } elseif ($providerId === LocationProviderId::Here) {
            assert($config instanceof HereConfig);
            $this->connector = new HereRoutingConnector($config);
        } elseif ($providerId === LocationProviderId::Esri) {
            assert($config instanceof EsriConfig);
            $this->connector = new EsriRoutingConnector($config);
        } elseif ($providerId === LocationProviderId::Osrm) {
            assert($config instanceof OsrmConfig);
            $this->connector = new OsrmRoutingConnector($config);
        } elseif ($providerId === LocationProviderId::TomTom) {
            assert($config instanceof TomTomConfig);
            $this->connector = new TomTomRoutingConnector($config);
        } else {
            throw new \InvalidArgumentException("Provider {$providerId->value} does not support routing");
        }
    }

    public function route(RoutingOptions $options): RoutingResult
    {
        return $this->connector->route($options);
    }
}
