<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Tests\Unit\Connector\Google;

use Danikp\LocationApis\Config\GoogleConfig;
use Danikp\LocationApis\Connector\Google\GoogleGeocodingConnector;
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

final class GoogleGeocodingConnectorTest extends TestCase
{
    #[Test]
    public function geocodeReturnsCorrectResult(): void
    {
        $json = json_encode([
            'status' => 'OK',
            'results' => [
                [
                    'formatted_address' => 'Tel Aviv',
                    'geometry' => [
                        'location' => ['lat' => 32.08, 'lng' => 34.78],
                    ],
                    'place_id' => 'abc',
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
        $config = new GoogleConfig(apiKey: 'test-api-key');
        $connector = new GoogleGeocodingConnector($config, $mockClient, $factory, $factory);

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
            'status' => 'OK',
            'results' => [
                [
                    'formatted_address' => 'Tel Aviv',
                    'geometry' => [
                        'location' => ['lat' => 32.08, 'lng' => 34.78],
                    ],
                    'place_id' => 'abc',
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
        $config = new GoogleConfig(apiKey: 'test-api-key');
        $connector = new GoogleGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->reverseGeocode(new ReverseGeocodeOptions(
            location: new LatLng(32.08, 34.78),
        ));

        self::assertSame('Tel Aviv', $result->formattedAddress);
        self::assertSame('abc', $result->placeId);
    }

    #[Test]
    public function autocompleteReturnsCorrectResult(): void
    {
        $json = json_encode([
            'status' => 'OK',
            'predictions' => [
                [
                    'description' => 'Tel Aviv, Israel',
                    'place_id' => 'abc',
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
        $config = new GoogleConfig(apiKey: 'test-api-key');
        $connector = new GoogleGeocodingConnector($config, $mockClient, $factory, $factory);

        $result = $connector->autocomplete(new AutocompleteOptions(input: 'Tel Aviv'));

        self::assertCount(1, $result->predictions);
        self::assertSame('Tel Aviv, Israel', $result->predictions[0]->description);
        self::assertSame('abc', $result->predictions[0]->placeId);
    }
}
