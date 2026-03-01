<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector\Esri;

use Danikp\LocationApis\Config\EsriConfig;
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

final class EsriGeocodingConnector extends BaseConnector implements GeocodingConnectorInterface
{
    private const GEOCODE_URL = 'https://geocode-api.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates';
    private const REVGEOCODE_URL = 'https://geocode-api.arcgis.com/arcgis/rest/services/World/GeocodeServer/reverseGeocode';
    private const SUGGEST_URL = 'https://geocode-api.arcgis.com/arcgis/rest/services/World/GeocodeServer/suggest';

    public function __construct(
        private readonly EsriConfig $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        parent::__construct($httpClient, $requestFactory, $streamFactory);
    }

    public function geocode(GeocodeOptions $options): GeocodeResult
    {
        $queryParams = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'singleLine' => $options->address,
            'outFields' => 'Place_addr,PlaceName',
        ];

        if ($options->language !== null) {
            $queryParams['langCode'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::GEOCODE_URL, $queryParams, $headers);
        $this->checkEsriError($data);

        $candidates = array_values(array_map(
            static fn(array $c): GeocodeCandidate => new GeocodeCandidate(
                formattedAddress: $c['address'],
                location: new LatLng($c['location']['y'], $c['location']['x']),
                placeId: $c['attributes']['UniqueID'] ?? null,
            ),
            $data['candidates'] ?? [],
        ));

        return new GeocodeResult(candidates: $candidates, raw: $data);
    }

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult
    {
        $queryParams = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'location' => $options->location->toLngLatString(),
        ];

        if ($options->language !== null) {
            $queryParams['langCode'] = $options->language;
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::REVGEOCODE_URL, $queryParams, $headers);
        $this->checkEsriError($data);

        return new ReverseGeocodeResult(
            formattedAddress: $data['address']['LongLabel'] ?? '',
            raw: $data,
        );
    }

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult
    {
        $queryParams = [
            'f' => 'json',
            'token' => $this->config->apiKey,
            'text' => $options->input,
        ];

        if ($options->location !== null) {
            $queryParams['location'] = $options->location->toLngLatString();
        }

        ['queryParams' => $queryParams, 'headers' => $headers] = $this->applyPassthrough($queryParams, [], $options->passthrough);

        $data = $this->sendGet(self::SUGGEST_URL, $queryParams, $headers);
        $this->checkEsriError($data);

        $predictions = array_values(array_map(
            static fn(array $s): AutocompletePrediction => new AutocompletePrediction(
                description: $s['text'],
                placeId: $s['magicKey'] ?? null,
            ),
            $data['suggestions'] ?? [],
        ));

        return new AutocompleteResult(predictions: $predictions, raw: $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function checkEsriError(array $data): void
    {
        if (!isset($data['error'])) {
            return;
        }

        throw new ConnectorError(
            message: $data['error']['message'],
            statusCode: (int) $data['error']['code'],
            providerCode: (string) $data['error']['code'],
            providerMessage: $data['error']['message'],
        );
    }
}
