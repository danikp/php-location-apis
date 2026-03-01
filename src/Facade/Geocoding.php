<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Facade;

use Danikp\LocationApis\Config\EsriConfig;
use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Config\HereConfig;
use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\Esri\EsriGeocodingConnector;
use Danikp\LocationApis\Connector\Google\GoogleGeocodingConnector;
use Danikp\LocationApis\Connector\Here\HereGeocodingConnector;
use Danikp\LocationApis\Connector\Mapbox\MapboxGeocodingConnector;
use Danikp\LocationApis\Connector\TomTom\TomTomGeocodingConnector;
use Danikp\LocationApis\Contract\GeocodingConnectorInterface;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteOptions;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteResult;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\GeocodeResult;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeResult;
use Danikp\LocationApis\Enum\LocationProviderId;

final class Geocoding implements GeocodingConnectorInterface
{
    private readonly GeocodingConnectorInterface $connector;

    public function __construct(
        public readonly LocationProviderId $providerId,
        GoogleConfig|MapboxConfig|HereConfig|EsriConfig|TomTomConfig $config,
    ) {
        if ($providerId === LocationProviderId::Google) {
            assert($config instanceof GoogleConfig);
            $this->connector = new GoogleGeocodingConnector($config);
        } elseif ($providerId === LocationProviderId::Mapbox) {
            assert($config instanceof MapboxConfig);
            $this->connector = new MapboxGeocodingConnector($config);
        } elseif ($providerId === LocationProviderId::Here) {
            assert($config instanceof HereConfig);
            $this->connector = new HereGeocodingConnector($config);
        } elseif ($providerId === LocationProviderId::Esri) {
            assert($config instanceof EsriConfig);
            $this->connector = new EsriGeocodingConnector($config);
        } elseif ($providerId === LocationProviderId::TomTom) {
            assert($config instanceof TomTomConfig);
            $this->connector = new TomTomGeocodingConnector($config);
        } else {
            throw new \InvalidArgumentException("Provider {$providerId->value} does not support geocoding");
        }
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        return $this->connector->geocode($options);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        return $this->connector->reverseGeocode($options);
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        return $this->connector->autocomplete($options);
    }
}
