<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\TomTom;

use Danikp\LocationApis\Config\TomTomConfig;
use Danikp\LocationApis\Connector\TomTom\TomTomGeocodingConnector;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteOptions;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeOptions;
use Danikp\LocationApis\DTO\LatLng;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class TomTomGeocodingConnectorTest extends TestCase
{
    #[Test]
    public function geocodeReturnsCorrectResult(): void
    {
        $json = json_encode([
            'summary' => ['numResults' => 1, 'totalResults' => 1],
            'results' => [
                [
                    'type' => 'Geography',
                    'id' => 'abc',
                    'score' => 1,
                    'address' => ['freeformAddress' => 'Tel Aviv'],
                    'position' => ['lat' => 32.08, 'lon' => 34.78],
                ],
            ],
        ]);

        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $factory = new HttpFactory();
        $config = new TomTomConfig(apiKey: 'test-api-key');
        $connector = new TomTomGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->geocode(new GeocodeOptions(address: 'Tel Aviv'));

        self::assertCount(1, $result->candidates);
        self::assertSame('Tel Aviv', $result->candidates[0]->formattedAddress);
        self::assertSame(32.08, $result->candidates[0]->location->lat);
        self::assertSame(34.78, $result->candidates[0]->location->lng);
        self::assertSame('abc', $result->candidates[0]->placeId);
    }

    #[Test]
    public function reverseGeocodeReturnsCorrectResult(): void
    {
        $json = json_encode([
            'summary' => ['numResults' => 1],
            'addresses' => [
                [
                    'address' => ['freeformAddress' => 'Tel Aviv, Israel'],
                    'position' => '32.08,34.78',
                    'id' => 'abc',
                ],
            ],
        ]);

        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $factory = new HttpFactory();
        $config = new TomTomConfig(apiKey: 'test-api-key');
        $connector = new TomTomGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->reverseGeocode(new ReverseGeocodeOptions(
            location: new LatLng(32.08, 34.78),
        ));

        self::assertSame('Tel Aviv, Israel', $result->formattedAddress);
        self::assertSame('abc', $result->placeId);
    }

    #[Test]
    public function autocompleteReturnsCorrectResult(): void
    {
        $json = json_encode([
            'summary' => ['numResults' => 1, 'totalResults' => 1],
            'results' => [
                [
                    'type' => 'POI',
                    'id' => 'abc',
                    'address' => ['freeformAddress' => 'Tel Aviv'],
                    'position' => ['lat' => 32.08, 'lon' => 34.78],
                ],
            ],
        ]);

        $mockClient = new class ($json) implements ClientInterface {
            public function __construct(private readonly string $json) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], $this->json);
            }
        };

        $factory = new HttpFactory();
        $config = new TomTomConfig(apiKey: 'test-api-key');
        $connector = new TomTomGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->autocomplete(new AutocompleteOptions(input: 'Tel Aviv'));

        self::assertCount(1, $result->predictions);
        self::assertSame('Tel Aviv', $result->predictions[0]->description);
        self::assertSame('abc', $result->predictions[0]->placeId);
    }
}
