<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Google;

use Danikp\LocationApis\Config\GoogleConfig;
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
use Danikp\LocationApis\Exception\ConnectorError;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class GoogleGeocodingConnector extends BaseConnector implements GeocodingConnectorInterface
{
    private const GEOCODE_URL = 'https://maps.googleapis.com/maps/api/geocode/json';
    private const AUTOCOMPLETE_URL = 'https://maps.googleapis.com/maps/api/place/autocomplete/json';

    public function __construct(
        private readonly GoogleConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        $queryParams = [
            'address' => $options->address,
            'key' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }
        if ($options->region !== null) {
            $queryParams['region'] = $options->region;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::GEOCODE_URL, $queryParams, $headers);
        $this->checkGoogleStatus($data['status'] ?? '', $data['error_message'] ?? null);

        $candidates = array_values(array_map(
            static fn(array $r): GeocodeCandidate => new GeocodeCandidate(
                formattedAddress: $r['formatted_address'],
                location: new LatLng($r['geometry']['location']['lat'], $r['geometry']['location']['lng']),
                placeId: $r['place_id'] ?? null,
            ),
            $data['results'] ?? [],
        ));

        return new GeocodeResult(candidates: $candidates, raw: $data);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        $queryParams = [
            'latlng' => $options->location->toLatLngString(),
            'key' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::GEOCODE_URL, $queryParams, $headers);
        $this->checkGoogleStatus($data['status'] ?? '', $data['error_message'] ?? null);

        $first = $data['results'][0] ?? null;

        return new ReverseGeocodeResult(
            formattedAddress: $first['formatted_address'] ?? '',
            placeId: $first['place_id'] ?? null,
            raw: $data,
        );
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        $queryParams = [
            'input' => $options->input,
            'key' => $this->config->apiKey,
        ];

        if ($options->language !== null) {
            $queryParams['language'] = $options->language;
        }
        if ($options->location !== null) {
            $queryParams['location'] = $options->location->toLatLngString();
        }
        if ($options->radius !== null) {
            $queryParams['radius'] = (string) $options->radius;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::AUTOCOMPLETE_URL, $queryParams, $headers);
        $this->checkGoogleStatus($data['status'] ?? '', $data['error_message'] ?? null);

        $predictions = array_values(array_map(
            static fn(array $p): AutocompletePrediction => new AutocompletePrediction(
                description: $p['description'],
                placeId: $p['place_id'] ?? null,
            ),
            $data['predictions'] ?? [],
        ));

        return new AutocompleteResult(predictions: $predictions, raw: $data);
    }

    private function checkGoogleStatus(string $status, ?string $errorMessage): void
    {
        if ($status === 'OK' || $status === 'ZERO_RESULTS') {
            return;
        }

        throw new ConnectorError(
            message: $errorMessage ?? "Google API returned status: {$status}",
            statusCode: 400,
            providerCode: $status,
            providerMessage: $errorMessage,
        );
    }
}
