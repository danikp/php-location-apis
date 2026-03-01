<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Mapbox;

use Danikp\LocationApis\Config\MapboxConfig;
use Danikp\LocationApis\Connector\Mapbox\MapboxGeocodingConnector;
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

final class MapboxGeocodingConnectorTest extends TestCase
{
    #[Test]
    public function geocodeReturnsCorrectResult(): void
    {
        $json = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'place_name' => 'Tel Aviv',
                    'center' => [34.78, 32.08],
                    'id' => 'place.123',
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
        $config = new MapboxConfig(accessToken: 'test-token');
        $connector = new MapboxGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->geocode(new GeocodeOptions(address: 'Tel Aviv'));

        self::assertCount(1, $result->candidates);
        self::assertSame('Tel Aviv', $result->candidates[0]->formattedAddress);
        self::assertSame(32.08, $result->candidates[0]->location->lat);
        self::assertSame(34.78, $result->candidates[0]->location->lng);
        self::assertSame('place.123', $result->candidates[0]->placeId);
    }

    #[Test]
    public function reverseGeocodeReturnsCorrectResult(): void
    {
        $json = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'place_name' => 'Tel Aviv',
                    'center' => [34.78, 32.08],
                    'id' => 'place.123',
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
        $config = new MapboxConfig(accessToken: 'test-token');
        $connector = new MapboxGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->reverseGeocode(new ReverseGeocodeOptions(
            location: new LatLng(32.08, 34.78),
        ));

        self::assertSame('Tel Aviv', $result->formattedAddress);
        self::assertSame('place.123', $result->placeId);
    }

    #[Test]
    public function autocompleteReturnsCorrectResult(): void
    {
        $json = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'place_name' => 'Tel Aviv, Israel',
                    'center' => [34.78, 32.08],
                    'id' => 'place.123',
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
        $config = new MapboxConfig(accessToken: 'test-token');
        $connector = new MapboxGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->autocomplete(new AutocompleteOptions(input: 'Tel Aviv'));

        self::assertCount(1, $result->predictions);
        self::assertSame('Tel Aviv, Israel', $result->predictions[0]->description);
        self::assertSame('place.123', $result->predictions[0]->placeId);
    }
}
