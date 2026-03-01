<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Facade;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Config\OsrmConfig;
use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\Esri\EsriMatrixConnector;
use Danikp\LocationApis\Connector\Google\GoogleMatrixConnector;
use Danikp\LocationApis\Connector\Here\HereMatrixConnector;
use Danikp\LocationApis\Connector\Mapbox\MapboxMatrixConnector;
use Danikp\LocationApis\Connector\Osrm\OsrmMatrixConnector;
use Danikp\LocationApis\Connector\TomTom\TomTomMatrixConnector;
use Danikp\LocationApis\Contract\MatrixConnectorInterface;
use Danikp\LocationApis\DTO\Matrix\MatrixOptions;
use Danikp\LocationApis\DTO\Matrix\MatrixResult;
use Danikp\LocationApis\Enum\LocationProviderId;

final class Matrix implements MatrixConnectorInterface
{
    private readonly MatrixConnectorInterface $connector;

    public function __construct(
        public readonly LocationProviderId $providerId,
        GoogleConfig|MapboxConfig|HereConfig|EsriConfig|OsrmConfig|TomTomConfig $config,
    ) {
        if ($providerId === LocationProviderId::Google) {
            assert($config instanceof GoogleConfig);
            $this->connector = new GoogleMatrixConnector($config);
        } elseif ($providerId === LocationProviderId::Mapbox) {
            assert($config instanceof MapboxConfig);
            $this->connector = new MapboxMatrixConnector($config);
        } elseif ($providerId === LocationProviderId::Here) {
            assert($config instanceof HereConfig);
            $this->connector = new HereMatrixConnector($config);
        } elseif ($providerId === LocationProviderId::Esri) {
            assert($config instanceof EsriConfig);
            $this->connector = new EsriMatrixConnector($config);
        } elseif ($providerId === LocationProviderId::Osrm) {
            assert($config instanceof OsrmConfig);
            $this->connector = new OsrmMatrixConnector($config);
        } elseif ($providerId === LocationProviderId::TomTom) {
            assert($config instanceof TomTomConfig);
            $this->connector = new TomTomMatrixConnector($config);
        } else {
            throw new \InvalidArgumentException("Provider {$providerId->value} does not support matrix");
        }
    }

    public function matrix(MatrixOptions $options): MatrixResult
    {
        return $this->connector->matrix($options);
    }
}
