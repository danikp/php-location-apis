<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Here;

use Danikp\LocationApis\Config\HereConfig;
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

final class HereGeocodingConnector extends BaseConnector implements GeocodingConnectorInterface
{
    private const GEOCODE_URL = 'https://geocode.search.hereapi.com/v1/geocode';
    private const REVGEOCODE_URL = 'https://revgeocode.search.hereapi.com/v1/revgeocode';
    private const AUTOCOMPLETE_URL = 'https://autocomplete.search.hereapi.com/v1/autocomplete';

    public function __construct(
        private readonly HereConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        $queryParams = [
            'q' => $options->address,
            'apiKey' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['lang'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::GEOCODE_URL, $queryParams, $headers);

        $candidates = array_values(array_map(
            static fn(array $item): GeocodeCandidate => new GeocodeCandidate(
                formattedAddress: $item['address']['label'],
                location: new LatLng($item['position']['lat'], $item['position']['lng']),
                placeId: $item['id'] ?? null,
            ),
            $data['items'] ?? [],
        ));

        return new GeocodeResult(candidates: $candidates, raw: $data);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        $queryParams = [
            'at' => $options->location->toLatLngString(),
            'apiKey' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['lang'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::REVGEOCODE_URL, $queryParams, $headers);

        $first = $data['items'][0] ?? null;

        return new ReverseGeocodeResult(
            formattedAddress: $first['address']['label'] ?? '',
            placeId: $first['id'] ?? null,
            raw: $data,
        );
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        $queryParams = [
            'q' => $options->input,
            'apiKey' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['lang'] = $options->language;
        }
        if ($options->location !== null) {
            $queryParams['at'] = $options->location->toLatLngString();
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::AUTOCOMPLETE_URL, $queryParams, $headers);

        $predictions = array_values(array_map(
            static fn(array $item): AutocompletePrediction => new AutocompletePrediction(
                description: $item['address']['label'] ?? $item['title'],
                placeId: $item['id'] ?? null,
            ),
            $data['items'] ?? [],
        ));

        return new AutocompleteResult(predictions: $predictions, raw: $data);
    }
}
