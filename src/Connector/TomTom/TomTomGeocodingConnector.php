<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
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

final class TomTomGeocodingConnector extends BaseConnector implements GeocodingConnectorInterface
{
    private const GEOCODE_URL = 'https://api.tomtom.com/search/2/geocode';
    private const REVERSE_GEOCODE_URL = 'https://api.tomtom.com/search/2/reverseGeocode';
    private const SEARCH_URL = 'https://api.tomtom.com/search/2/search';

    public function __construct(
        private readonly TomTomConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        $url = self::GEOCODE_URL . '/' . rawurlencode($options->address) . '.json';

        $queryParams = ['key' => $this->config->apiKey];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }
        if ($options->region !== null) {
            $queryParams['countrySet'] = $options->region;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $candidates = array_values(array_map(
            static fn(array $r): GeocodeCandidate => new GeocodeCandidate(
                formattedAddress: $r['address']['freeformAddress'],
                location: new LatLng($r['position']['lat'], $r['position']['lon']),
                placeId: $r['id'] ?? null,
            ),
            $data['results'] ?? [],
        ));

        return new GeocodeResult(candidates: $candidates, raw: $data);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        $url = self::REVERSE_GEOCODE_URL . "/{$options->location->lat},{$options->location->lng}.json";

        $queryParams = ['key' => $this->config->apiKey];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $first = $data['addresses'][0] ?? null;

        return new ReverseGeocodeResult(
            formattedAddress: $first['address']['freeformAddress'] ?? '',
            placeId: $first['id'] ?? null,
            raw: $data,
        );
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        $url = self::SEARCH_URL . '/' . rawurlencode($options->input) . '.json';

        $queryParams = [
            'key' => $this->config->apiKey,
            'limit' => '5',
        ];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }
        if ($options->location !== null) {
            $queryParams['lat'] = (string) $options->location->lat;
            $queryParams['lon'] = (string) $options->location->lng;
        }
        if ($options->radius !== null) {
            $queryParams['radius'] = (string) $options->radius;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet($url, $queryParams, $headers);

        $predictions = array_values(array_map(
            static fn(array $r): AutocompletePrediction => new AutocompletePrediction(
                description: isset($r['poi']['name'])
                    ? "{$r['poi']['name']}, {$r['address']['freeformAddress']}"
                    : $r['address']['freeformAddress'],
                placeId: $r['id'] ?? null,
            ),
            $data['results'] ?? [],
        ));

        return new AutocompleteResult(predictions: $predictions, raw: $data);
    }
}
