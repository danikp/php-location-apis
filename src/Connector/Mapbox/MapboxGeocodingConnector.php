<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Connector\BaseConnector;
use Danikp\LocationApis\Contract\GeocodingConnectorInterface;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteOptions;
use Danikp\LocationApis\DTO\Geocoding\AutocompletePrediction;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteResult;
use Danikp\LocationApis\DTO\Geocoding\GeocodeCandidate;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\GeocodeResult;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeResult;
use Danikp\LocationApis\DTO\LatLng;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class MapboxGeocodingConnector extends BaseConnector implements GeocodingConnectorInterface
{
    private const GEOCODING_URL = 'https://api.mapbox.com/geocoding/v5/mapbox.places';

    public function __construct(
        private readonly MapboxConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        $url = self::GEOCODING_URL . '/' . rawurlencode($options->address) . '.json';

        $queryParams = ['access_token' => $this->config->accessToken];
        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $candidates = array_values(array_map(
            static fn(array $f): GeocodeCandidate => new GeocodeCandidate(
                formattedAddress: $f['place_name'],
                location: new LatLng($f['center'][1], $f['center'][0]),
                placeId: $f['id'] ?? null,
            ),
            $data['features'] ?? [],
        ));

        return new GeocodeResult(candidates: $candidates, raw: $data);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        $url = self::GEOCODING_URL . "/{$options->location->lng},{$options->location->lat}.json";

        $queryParams = ['access_token' => $this->config->accessToken];
        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $first = $data['features'][0] ?? null;

        return new ReverseGeocodeResult(
            formattedAddress: $first['place_name'] ?? '',
            placeId: $first['id'] ?? null,
            raw: $data,
        );
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        $url = self::GEOCODING_URL . '/' . rawurlencode($options->input) . '.json';

        $queryParams = [
            'access_token' => $this->config->accessToken,
            'autocomplete' => 'true',
        ];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }
        if ($options->location !== null) {
            $queryParams['proximity'] = $options->location->toLngLatString();
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $predictions = array_values(array_map(
            static fn(array $f): AutocompletePrediction => new AutocompletePrediction(
                description: $f['place_name'],
                placeId: $f['id'] ?? null,
            ),
            $data['features'] ?? [],
        ));

        return new AutocompleteResult(predictions: $predictions, raw: $data);
    }
}
